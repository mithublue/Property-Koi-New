<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\PropertyInternationalDetail;
use App\Models\PropertyMedia;
use App\Services\CloudinaryService;
use App\Services\MarketService;
use App\Services\SeoService;
use App\Services\WatermarkService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Admin CRUD for Turkey / Malaysia listings. Kept separate from the BD property form on purpose,
 * so BD listing flows (katha, block, verification, FB auto-post) are never touched.
 */
class InternationalPropertyController extends Controller
{
    public function index(Request $request): View
    {
        $country = strtoupper((string) $request->input('country', 'TR'));
        abort_unless(MarketService::find($country) && $country !== 'BD', 404);

        $properties = Property::inCountry($country)
            ->with(['internationalDetail', 'media'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%' . $request->input('search') . '%';
                $query->where(fn ($q) => $q->where('title', 'like', $search)->orWhere('property_code', 'like', $search));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.international.index', [
            'properties' => $properties,
            'country' => $country,
            'market' => MarketService::find($country),
            'isLive' => MarketService::isLive($country),
        ]);
    }

    public function create(Request $request): View
    {
        $country = strtoupper((string) $request->input('country', 'TR'));
        abort_unless(MarketService::find($country) && $country !== 'BD', 404);

        return view('admin.international.form', [
            'property' => new Property(['country' => $country, 'currency' => MarketService::find($country)['currency'], 'status' => 'draft']),
            'detail' => new PropertyInternationalDetail(['completion_status' => 'ready', 'listing_kind' => 'apartment', 'video_tour_available' => true]),
            'market' => MarketService::find($country),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $market = MarketService::find($validated['country']);

        $property = Property::create([
            'property_code' => $validated['country'] . '-' . strtoupper(Str::random(6)),
            'title' => $validated['title'],
            'slug' => Str::slug(Str::ascii($validated['title'])) . '-' . strtolower(Str::random(5)),
            'description' => $validated['description'] ?? null,
            'type' => $this->bdTypeFor($validated['listing_kind']),
            'country' => $validated['country'],
            'currency' => $validated['currency'] ?? $market['currency'],
            'area' => $validated['city'],
            'sub_area' => $validated['district'] ?? null,
            'status' => $validated['status'],
            'is_featured' => $request->boolean('is_featured'),
            'is_negotiable' => true,
            'created_by_user_id' => auth()->id(),
        ]);

        $property->internationalDetail()->create($this->detailAttributes($validated, $request));
        $this->storeUploadedImages($property, $request);
        $this->afterSave($property);

        return redirect()->route('admin.international.edit', $property)
            ->with('success', "লিস্টিং #{$property->property_code} তৈরি হয়েছে।");
    }

    public function edit(Property $property): View
    {
        abort_if($property->isBangladesh(), 404);
        $property->load(['internationalDetail', 'media']);

        return view('admin.international.form', [
            'property' => $property,
            'detail' => $property->internationalDetail ?? new PropertyInternationalDetail(),
            'market' => MarketService::find($property->country),
        ]);
    }

    public function update(Request $request, Property $property): RedirectResponse
    {
        abort_if($property->isBangladesh(), 404);
        $validated = $this->validatePayload($request);

        $property->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'type' => $this->bdTypeFor($validated['listing_kind']),
            'currency' => $validated['currency'] ?? $property->currency,
            'area' => $validated['city'],
            'sub_area' => $validated['district'] ?? null,
            'status' => $validated['status'],
            'is_featured' => $request->boolean('is_featured'),
        ]);

        $property->internationalDetail()->updateOrCreate(
            ['property_id' => $property->id],
            $this->detailAttributes($validated, $request)
        );

        foreach ((array) $request->input('delete_media', []) as $mediaId) {
            PropertyMedia::where('property_id', $property->id)->whereKey($mediaId)->delete();
        }
        if ($request->filled('cover_media_id')) {
            PropertyMedia::where('property_id', $property->id)->update(['is_cover' => false]);
            PropertyMedia::where('property_id', $property->id)->whereKey($request->input('cover_media_id'))->update(['is_cover' => true]);
        }
        $this->storeUploadedImages($property, $request);
        $this->afterSave($property);

        return redirect()->route('admin.international.edit', $property)->with('success', 'সংরক্ষণ হয়েছে।');
    }

    public function destroy(Property $property): RedirectResponse
    {
        abort_if($property->isBangladesh(), 404);
        $country = $property->country;
        $property->delete();

        return redirect()->route('admin.international.index', ['country' => $country])->with('success', 'লিস্টিং মুছে ফেলা হয়েছে।');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validatePayload(Request $request): array
    {
        $request->merge([
            'amenities_text' => (string) $request->input('amenities_text', ''),
            'nearby_text' => (string) $request->input('nearby_text', ''),
        ]);

        return $request->validate([
            'country' => 'required|in:TR,MY',
            'currency' => 'nullable|in:USD,TRY,MYR',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:10000',
            'status' => 'required|in:draft,live,sold',
            'listing_kind' => 'required|in:' . implode(',', PropertyInternationalDetail::LISTING_KINDS),
            'city' => 'required|string|max:100',
            'district' => 'nullable|string|max:100',
            'city_side' => 'nullable|in:european,asian',
            'room_format' => 'nullable|string|max:20',
            'bedrooms' => 'nullable|integer|min:0|max:50',
            'bathrooms' => 'nullable|integer|min:0|max:50',
            'size_net_sqm' => 'nullable|numeric|min:0',
            'size_gross_sqm' => 'nullable|numeric|min:0',
            'size_sqft' => 'nullable|numeric|min:0',
            'floor_number' => 'nullable|integer|min:-5|max:200',
            'total_floors' => 'nullable|integer|min:0|max:200',
            'price' => 'required|numeric|min:0',
            'completion_status' => 'required|in:' . implode(',', PropertyInternationalDetail::COMPLETION_STATUSES),
            'completion_date' => 'nullable|date',
            'title_deed_status' => 'nullable|in:ready,pending',
            'tenure' => 'nullable|in:freehold,leasehold',
            'lease_years' => 'nullable|integer|min:1|max:999',
            'furnishing' => 'nullable|in:full,partial,none',
            'installment_note' => 'nullable|string|max:255',
            'partner_name' => 'nullable|string|max:255',
            'partner_type' => 'nullable|in:developer,agent',
            'amenities_text' => 'nullable|string|max:2000',
            'nearby_text' => 'nullable|string|max:2000',
            'images' => 'nullable|array|max:20',
            'images.*' => 'image|max:10240',
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    protected function detailAttributes(array $validated, Request $request): array
    {
        $nearby = collect(preg_split('/\r?\n/', $validated['nearby_text'] ?? ''))
            ->map(fn (string $line) => trim($line))
            ->filter()
            ->map(function (string $line): array {
                // "Metro station | 5"
                [$label, $minutes] = array_pad(array_map('trim', explode('|', $line, 2)), 2, null);

                return ['label' => $label, 'minutes' => $minutes !== null && $minutes !== '' ? (int) $minutes : null];
            })
            ->values()
            ->all();

        $amenities = collect(preg_split('/[\r\n,]+/', $validated['amenities_text'] ?? ''))
            ->map(fn (string $item) => trim($item))
            ->filter()
            ->values()
            ->all();

        $roomFormat = $validated['room_format'] ?? null;
        $bedrooms = $validated['bedrooms'] ?? null;
        if ($bedrooms === null && $roomFormat && preg_match('/^(\d)\+\d$/', $roomFormat, $matches)) {
            $bedrooms = (int) $matches[1];
        }

        return [
            'listing_kind' => $validated['listing_kind'],
            'city' => $validated['city'],
            'district' => $validated['district'] ?? null,
            'city_side' => $validated['city_side'] ?? null,
            'room_format' => $roomFormat,
            'bedrooms' => $bedrooms,
            'bathrooms' => $validated['bathrooms'] ?? null,
            'size_net_sqm' => $validated['size_net_sqm'] ?? null,
            'size_gross_sqm' => $validated['size_gross_sqm'] ?? null,
            'size_sqft' => $validated['size_sqft'] ?? null,
            'floor_number' => $validated['floor_number'] ?? null,
            'total_floors' => $validated['total_floors'] ?? null,
            'price' => $validated['price'],
            'price_is_starting_from' => $request->boolean('price_is_starting_from'),
            'completion_status' => $validated['completion_status'],
            'completion_date' => $validated['completion_date'] ?? null,
            'title_deed_status' => $validated['title_deed_status'] ?? null,
            'citizenship_eligible' => $request->boolean('citizenship_eligible'),
            'residence_permit_eligible' => $request->boolean('residence_permit_eligible'),
            'tenure' => $validated['tenure'] ?? null,
            'lease_years' => $validated['lease_years'] ?? null,
            'foreigner_eligible' => $request->boolean('foreigner_eligible', true),
            'furnishing' => $validated['furnishing'] ?? null,
            'has_installment' => $request->boolean('has_installment'),
            'installment_note' => $validated['installment_note'] ?? null,
            'partner_name' => $validated['partner_name'] ?? null,
            'partner_type' => $validated['partner_type'] ?? null,
            'documents_seen' => $request->boolean('documents_seen'),
            'video_tour_available' => $request->boolean('video_tour_available'),
            'amenities' => $amenities ?: null,
            'nearby' => $nearby ?: null,
        ];
    }

    /**
     * properties.type is a BD enum; map international kinds onto it so legacy code never sees an unknown type.
     */
    protected function bdTypeFor(string $listingKind): string
    {
        return $listingKind === 'commercial' ? 'commercial' : 'flat';
    }

    protected function storeUploadedImages(Property $property, Request $request): void
    {
        $files = $request->file('images', []);
        if (empty($files)) {
            return;
        }

        $hasCover = PropertyMedia::where('property_id', $property->id)->where('is_cover', true)->exists();
        $sortOrder = (int) PropertyMedia::where('property_id', $property->id)->max('sort_order');

        foreach ($files as $file) {
            $path = $this->storeImage($file);
            if ($path === null) {
                continue;
            }

            PropertyMedia::create([
                'property_id' => $property->id,
                'file_path' => $path,
                'media_type' => 'photo',
                'sort_order' => ++$sortOrder,
                'is_cover' => !$hasCover,
            ]);
            $hasCover = true;
        }
    }

    /**
     * Same pipeline as UploadController: WebP (+ watermark), then Cloudinary when configured.
     */
    protected function storeImage(UploadedFile $file): ?string
    {
        $uploadDir = public_path('uploads/properties');
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $filename = 'intl_' . date('Ymd_His') . '_' . Str::random(8) . '.webp';
        $destPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;
        $relativePath = 'uploads/properties/' . $filename;

        if (!WatermarkService::convertToWebp($file->getRealPath(), $destPath, true)) {
            return null;
        }

        $cloudUrl = CloudinaryService::upload($destPath);
        if ($cloudUrl && file_exists($destPath)) {
            @unlink($destPath);
        }

        return $cloudUrl ?: $relativePath;
    }

    protected function afterSave(Property $property): void
    {
        if ($property->status === 'live' && MarketService::isLive($property->country)) {
            SeoService::pingIndexNow($property);
        }
    }
}
