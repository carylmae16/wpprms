<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatalogItem;
use App\Models\CatalogItemPriceHistory;
use App\Models\Document;
use App\Models\ItemCategory;
use App\Models\SystemSetting;
use App\Models\UnitOfMeasurement;
use App\Services\AuditService;
use App\Services\DocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CatalogItemController extends Controller
{
    public function __construct(
        protected AuditService $auditService,
        protected DocumentService $documentService
    ) {}

    public function index(Request $request): View
    {
        $query = CatalogItem::with([
            'category',
            'priceUpdatedBy',
            'priceHistories.updatedBy',
            'priceHistories.document',
            'documents.uploadedBy',
        ]);

        if ($search = $request->string('search')->trim()->toString()) {
            $lower = strtolower($search);
            $coaMap = [
                'ris' => CatalogItem::TYPE_CONSUMABLE,
                'ics' => CatalogItem::TYPE_SEMI_EXPENDABLE,
                'par' => CatalogItem::TYPE_PPE,
            ];

            $query->where(function ($q) use ($search, $lower, $coaMap) {
                $q->where('item_code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('specifications', 'like', "%{$search}%")
                    ->orWhere('item_type', 'like', "%{$search}%")
                    ->orWhere('pricing_source_name', 'like', "%{$search}%")
                    ->orWhereHas('category', fn ($cat) => $cat->where('name', 'like', "%{$search}%"));

                if (isset($coaMap[$lower])) {
                    $q->orWhere('item_type', $coaMap[$lower]);
                }
            });
        }

        if ($type = $request->string('item_type')->trim()->toString()) {
            $query->where('item_type', $type);
        }

        if ($refStatus = $request->string('pricing_status')->trim()->toString()) {
            $validityDays = max(1, (int) SystemSetting::getValue('catalog_price_validity_days', 180));
            $cutoff = now()->subDays($validityDays)->toDateString();

            if ($refStatus === 'missing_reference') {
                $query->where(function ($q) {
                    $q->whereNull('pricing_reference_type')->orWhereNull('price_reference_date');
                });
            } elseif ($refStatus === 'outdated') {
                $query->whereNotNull('pricing_reference_type')
                    ->whereNotNull('price_reference_date')
                    ->where('price_reference_date', '<', $cutoff);
            } elseif ($refStatus === 'verified') {
                $query->whereNotNull('pricing_reference_type')
                    ->whereNotNull('price_reference_date')
                    ->where('price_reference_date', '>=', $cutoff);
            }
        }

        $items = $query->orderBy('item_code')->paginate(15)->withQueryString();
        $categories = ItemCategory::where('is_active', true)->orderBy('name')->get();
        $uoms = UnitOfMeasurement::where('is_active', true)->orderBy('name')->get();
        $referenceTypes = CatalogItem::REFERENCE_TYPES;
        $priceValidityDays = (int) SystemSetting::getValue('catalog_price_validity_days', 180);

        return view('admin.catalog.index', compact(
            'items',
            'categories',
            'uoms',
            'referenceTypes',
            'priceValidityDays'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:item_categories,id'],
            'item_code' => ['nullable', 'string', 'max:60', 'unique:catalog_items,item_code'],
            'name' => ['required', 'string', 'max:255'],
            'specifications' => ['nullable', 'string'],
            'unit_of_measure' => ['required', 'string', 'max:50'],
            'item_type' => ['required', 'in:consumable,semi_expendable,ppe'],
            'default_unit_cost' => ['required', 'numeric', 'min:0'],
            'reorder_level' => ['required', 'integer', 'min:0'],
            'pricing_reference_type' => ['nullable', Rule::in(array_keys(CatalogItem::REFERENCE_TYPES))],
            'pricing_reference_description' => ['nullable', 'string', 'max:1000'],
            'pricing_source_name' => ['nullable', 'string', 'max:200'],
            'price_reference_date' => ['nullable', 'date', 'before_or_equal:today'],
            'supporting_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.DocumentService::MAX_FILE_SIZE_KB],
        ]);

        $user = $request->user();
        $hasPricingMeta = ! empty($validated['pricing_reference_type']) || ! empty($validated['price_reference_date']);

        $item = DB::transaction(function () use ($request, $validated, $user, $hasPricingMeta): CatalogItem {
            $payload = collect($validated)->except('supporting_document')->all();
            $manualCode = trim((string) ($payload['item_code'] ?? ''));
            $payload['item_code'] = $manualCode !== ''
                ? $manualCode
                : $this->generateNextItemCode($payload['item_type']);

            $item = CatalogItem::create($payload + [
                'is_active' => true,
                'price_reviewed_at' => $hasPricingMeta ? now() : null,
                'price_updated_by_user_id' => $user->id,
            ]);

            $document = null;
            if ($request->hasFile('supporting_document')) {
                $document = $this->documentService->store(
                    $request->file('supporting_document'),
                    $item,
                    $user,
                    'catalog_price_reference',
                    $validated['pricing_reference_description'] ?? 'Catalog estimated cost supporting reference'
                );
            }

            CatalogItemPriceHistory::create([
                'catalog_item_id' => $item->id,
                'previous_unit_cost' => null,
                'new_unit_cost' => $item->default_unit_cost,
                'pricing_reference_type' => $item->pricing_reference_type,
                'pricing_reference_description' => $item->pricing_reference_description,
                'pricing_source_name' => $item->pricing_source_name,
                'price_reference_date' => $item->price_reference_date,
                'updated_by_user_id' => $user->id,
                'document_id' => $document?->id,
                'recorded_at' => now(),
            ]);

            $this->auditService->log('catalog_item.created', $item, null, $item->only([
                'item_code',
                'name',
                'item_type',
                'default_unit_cost',
                'pricing_reference_type',
                'pricing_source_name',
                'price_reference_date',
            ]));

            return $item;
        });

        return redirect()->route('catalog.index')
            ->with('status', "Catalog item {$item->name} ({$item->item_code}) added with pricing record.");
    }

    protected function generateNextItemCode(string $itemType): string
    {
        $prefix = match ($itemType) {
            CatalogItem::TYPE_PPE => 'PPE',
            CatalogItem::TYPE_SEMI_EXPENDABLE => 'SEMI',
            default => 'SUP',
        };

        $existingCodes = CatalogItem::where('item_code', 'like', "{$prefix}-%")
            ->pluck('item_code');

        $maxNumber = 0;
        foreach ($existingCodes as $code) {
            if (preg_match('/^'.preg_quote($prefix, '/').'-(\d+)$/', (string) $code, $matches)) {
                $maxNumber = max($maxNumber, (int) $matches[1]);
            }
        }

        $next = $maxNumber + 1;
        do {
            $candidate = sprintf('%s-%04d', $prefix, $next);
            $next++;
        } while (CatalogItem::where('item_code', $candidate)->exists());

        return $candidate;
    }

    public function update(Request $request, CatalogItem $catalogItem): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:item_categories,id'],
            'item_code' => ['required', 'string', 'max:60', Rule::unique('catalog_items', 'item_code')->ignore($catalogItem->id)],
            'name' => ['required', 'string', 'max:255'],
            'specifications' => ['nullable', 'string'],
            'unit_of_measure' => ['required', 'string', 'max:50'],
            'item_type' => ['required', 'in:consumable,semi_expendable,ppe'],
            'default_unit_cost' => ['required', 'numeric', 'min:0'],
            'reorder_level' => ['required', 'integer', 'min:0'],
            'is_active' => ['boolean'],
            'pricing_reference_type' => ['nullable', Rule::in(array_keys(CatalogItem::REFERENCE_TYPES))],
            'pricing_reference_description' => ['nullable', 'string', 'max:1000'],
            'pricing_source_name' => ['nullable', 'string', 'max:200'],
            'price_reference_date' => ['nullable', 'date', 'before_or_equal:today'],
            'supporting_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.DocumentService::MAX_FILE_SIZE_KB],
        ]);

        $user = $request->user();

        DB::transaction(function () use ($request, $validated, $catalogItem, $user): void {
            $oldCost = (float) $catalogItem->default_unit_cost;
            $newCost = (float) $validated['default_unit_cost'];
            $oldRefType = $catalogItem->pricing_reference_type;
            $oldRefDate = $catalogItem->price_reference_date?->toDateString();

            $old = $catalogItem->only([
                'item_code',
                'name',
                'item_type',
                'default_unit_cost',
                'pricing_reference_type',
                'pricing_source_name',
                'price_reference_date',
                'is_active',
            ]);

            $payload = collect($validated)->except('supporting_document')->all();
            $priceOrRefChanged = abs($oldCost - $newCost) > 0.0001
                || $oldRefType !== ($validated['pricing_reference_type'] ?? null)
                || $oldRefDate !== ($validated['price_reference_date'] ?? null)
                || $request->hasFile('supporting_document');

            $catalogItem->update($payload + [
                'is_active' => $request->boolean('is_active', false),
                'price_reviewed_at' => $priceOrRefChanged ? now() : $catalogItem->price_reviewed_at,
                'price_updated_by_user_id' => $priceOrRefChanged ? $user->id : $catalogItem->price_updated_by_user_id,
            ]);

            $document = null;
            if ($request->hasFile('supporting_document')) {
                $document = $this->documentService->store(
                    $request->file('supporting_document'),
                    $catalogItem,
                    $user,
                    'catalog_price_reference',
                    $validated['pricing_reference_description'] ?? 'Updated catalog estimated cost reference'
                );
            }

            if ($priceOrRefChanged) {
                CatalogItemPriceHistory::create([
                    'catalog_item_id' => $catalogItem->id,
                    'previous_unit_cost' => $oldCost,
                    'new_unit_cost' => $newCost,
                    'pricing_reference_type' => $catalogItem->pricing_reference_type,
                    'pricing_reference_description' => $catalogItem->pricing_reference_description,
                    'pricing_source_name' => $catalogItem->pricing_source_name,
                    'price_reference_date' => $catalogItem->price_reference_date,
                    'updated_by_user_id' => $user->id,
                    'document_id' => $document?->id,
                    'recorded_at' => now(),
                ]);
            }

            $this->auditService->log('catalog_item.updated', $catalogItem, $old, $catalogItem->fresh()->only([
                'item_code',
                'name',
                'item_type',
                'default_unit_cost',
                'pricing_reference_type',
                'pricing_source_name',
                'price_reference_date',
                'is_active',
            ]));
        });

        return redirect()->route('catalog.index')
            ->with('status', "Catalog item {$catalogItem->name} updated. Existing historical PPMP/APP/PR records remain unchanged.");
    }

    public function downloadDocument(CatalogItem $catalogItem, Document $document): StreamedResponse
    {
        if ($document->documentable_type !== CatalogItem::class || (int) $document->documentable_id !== (int) $catalogItem->id) {
            abort(404, 'Supporting document does not belong to this catalog item.');
        }

        return $this->documentService->download($document);
    }

    public function destroy(CatalogItem $catalogItem): RedirectResponse
    {
        $inUse = DB::table('ppmp_items')->where('catalog_item_id', $catalogItem->id)->exists()
            || DB::table('inventory_stocks')->where('catalog_item_id', $catalogItem->id)->exists()
            || DB::table('properties')->where('catalog_item_id', $catalogItem->id)->exists();

        if ($inUse) {
            return back()->withErrors(['catalog' => 'Cannot delete catalog item already referenced by PPMPs, stock, or property records. Deactivate it instead.']);
        }

        $name = $catalogItem->name;
        $this->auditService->log('catalog_item.deleted', $catalogItem, ['item_code' => $catalogItem->item_code, 'name' => $name], null);
        $catalogItem->delete();

        return redirect()->route('catalog.index')
            ->with('status', "Catalog item {$name} deleted.");
    }
}
