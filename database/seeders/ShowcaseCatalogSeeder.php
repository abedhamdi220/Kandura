<?php

namespace Database\Seeders;

use App\Enums\DesignOptionType;
use App\Models\Customer;
use App\Models\Design;
use App\Models\DesignOption;
use App\Models\Media;
use App\Services\ShowcaseCatalogOwner;
use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ShowcaseCatalogSeeder extends Seeder
{
    public function run(): void
    {
        // Validate the configured disk and private-bucket separation before any database writes.
        resolve_showcase_media_storage();

        $spritePath = public_path('assets/showcase/catalog-sprite.webp');

        if (
            ! is_file($spritePath)
            || ! function_exists('imagecreatefromwebp')
            || ! function_exists('imagecrop')
            || ! function_exists('imagewebp')
        ) {
            throw new RuntimeException('The optimized showcase WebP sprite or required GD WebP support is unavailable.');
        }

        $sprite = @imagecreatefromwebp($spritePath);

        if (! $sprite || imagesx($sprite) !== 1024 || imagesy($sprite) !== 1280) {
            if ($sprite) {
                imagedestroy($sprite);
            }

            throw new RuntimeException('The showcase sprite must be a valid 1024 × 1280 WebP image.');
        }

        try {
            // Validate media availability before making any database changes.
            $this->call([SizeSeeder::class, DesignOptionSeeder::class]);

            $owner = app(ShowcaseCatalogOwner::class)->getOrCreate();
            $options = $this->seedOptions();

            $this->seedDesigns($owner, $options, $sprite);
            $this->seedAdditionalDesigns($owner, $options, $sprite);
        } finally {
            imagedestroy($sprite);
        }

        $this->command?->info('Kandura showcase catalog is ready. Designs remain drafts until a Super Admin publishes them.');
    }

    private function seedOptions(): array
    {
        $definitions = [
            ['color','white','White','أبيض',['hex'=>'#F7F7F5'],0,true],
            ['color','off-white-cream','Off-White (Cream)','سكري (كريمي)',['hex'=>'#F1E9D9'],0,true],
            ['color','warm-beige','Warm Beige','بيج دافئ',['hex'=>'#CBB394'],0,false],
            ['color','light-yellow-zafrani','Light Yellow (Zafrani)','أصفر زعفراني',['hex'=>'#E7D18B'],0,false],
            ['color','light-grey','Light Grey','رمادي فاتح',['hex'=>'#D8D9D8'],0,false],
            ['color','dark-grey','Dark Grey','رمادي غامق',['hex'=>'#55565B'],0,false],
            ['color','navy-blue','Navy Blue','كحلي',['hex'=>'#17263D'],0,true],
            ['color','brown','Brown','بني',['hex'=>'#76523C'],0,false],
            ['color','black','Black','أسود',['hex'=>'#171717'],0,false],
            ['color','sky-blue','Sky Blue','أزرق سماوي',['hex'=>'#A9C7DE'],0,false],
            ['color','olive-green','Olive Green','أخضر زيتوني',['hex'=>'#465B45'],0,false],
            ['color','burgundy','Burgundy','عنابي',['hex'=>'#652F43'],0,false],
            ['color','sandstone','Sandstone','رملي حجري',['hex'=>'#B99C7B'],0,false],

            ['fabric','japanese-spun-premium','Japanese Spun (Premium)','سبن ياباني (فاخر)',['texture'=>'smooth','suggested_price_adjustment_aed'=>40],0,true],
            ['fabric','mixed-cotton','Mixed Cotton','قطن مخلوط',['texture'=>'cotton','suggested_price_adjustment_aed'=>0],0,false],
            ['fabric','polyester-soft','Polyester (Soft)','بوليستر (ناعم)',['texture'=>'soft','suggested_price_adjustment_aed'=>0],0,false],
            ['fabric','toyobo','Toyobo','تويوبو',['texture'=>'fine-weave','suggested_price_adjustment_aed'=>45],0,true],
            ['fabric','fine-wool-winter','Fine Wool (Winter)','صوف ناعم (شتوي)',['texture'=>'wool','suggested_price_adjustment_aed'=>50],0,false],
            ['fabric','linen-blend','Linen Blend','مزيج كتان',['texture'=>'linen','suggested_price_adjustment_aed'=>15],0,false],

            ['collar','round-emirati','Round (Emirati Style)','دائري (إماراتي)',['style'=>'round-emirati'],0,true],
            ['collar','high-neck-saudi','High Neck (Saudi Style)','مرتفع (سعودي)',['style'=>'high-neck-saudi'],0,true],
            ['collar','shirt-collar-kuwaiti','Shirt Collar (Kuwaiti Style)','قلبة قميص (كويتي)',['style'=>'shirt-collar-kuwaiti'],0,false],
            ['collar','minimal-mandarin','Minimal Mandarin Collar','ياقة ماندارين بسيطة',['style'=>'minimal-mandarin'],0,false],
            ['collar','split-classic','Split Classic Collar','ياقة كلاسيكية مشقوقة',['style'=>'split-classic'],0,false],

            ['sleeve','standard-loose','Standard Loose','سادة (وسيع)',['style'=>'standard-loose'],0,true],
            ['sleeve','cuff-kabuk','Cuff (Kabuk)','كبك',['style'=>'cuff-kabuk','suggested_price_adjustment_aed'=>15],0,true],
            ['sleeve','slim-cuff','Slim Cuff','كبك نحيف',['style'=>'slim-cuff','suggested_price_adjustment_aed'=>20],0,false],
            ['sleeve','double-button-cuff','Double Button Cuff','كبك بزرين',['style'=>'double-button-cuff','suggested_price_adjustment_aed'=>25],0,false],

            ['button','hidden','Hidden','مخفي',['style'=>'hidden'],0,true],
            ['button','visible-plastic','Visible (Plastic)','ظاهر (بلاستيك)',['style'=>'visible-plastic'],0,false],
            ['button','visible-fabric-covered','Visible (Fabric Covered)','ظاهر (مغلف قماش)',['style'=>'visible-fabric-covered','suggested_price_adjustment_aed'=>10],0,false],
            ['button','snap-button','Snap Button (Press)','كبس (طقطق)',['style'=>'snap-button'],0,false],
            ['button','premium-metal','Premium Metal Accent','تفصيل معدني فاخر',['style'=>'premium-metal','suggested_price_adjustment_aed'=>25],0,true],
        ];

        $ids = [];
        $sortByType = [];

        foreach ($definitions as [$type, $slug, $en, $ar, $value, $price, $featured]) {
            $enum = DesignOptionType::from($type);
            $legacy = DesignOption::query()
                ->where('type', $type)
                ->get()
                ->first(fn (DesignOption $item) => $item->getTranslation('name', 'en', false) === $en);

            $option = DesignOption::query()->where('slug', $slug)->first();

            if (! $option && $legacy && ! $legacy->slug) {
                $option = $legacy;
            }

            if (! $option) {
                $option = new DesignOption();
            } elseif ($option->slug) {
                $ids[$slug] = $option->id;
                if ($type !== 'color') {
                    $this->attachGeneratedMedia(
                        $option,
                        "showcase/options/{$slug}.svg",
                        $this->optionSvg($type, $en, $value),
                    );
                }
                continue; // Preserve edits but repair missing default media on a repeat seed.
            }

            $sortByType[$type] = ($sortByType[$type] ?? 0) + 1;
            $description = $this->optionDescription($type, $en, $ar);

            $option->fill([
                'type' => $enum,
                'slug' => $slug,
                'name' => ['en' => $en, 'ar' => $ar],
                'title' => ['en' => $en, 'ar' => $ar],
                'subtitle' => [
                    'en' => 'Choose this detail for your preferred look.',
                    'ar' => 'اختر هذا التفصيل للإطلالة التي تفضلها.',
                ],
                'description' => $description,
                'value' => array_merge($value, [
                    'suggested_price_adjustment_aed' => $value['suggested_price_adjustment_aed'] ?? $price,
                ]),
                'price_adjustment' => 0, // Suggestions are metadata, not active checkout prices.
                'is_active' => true,
                'is_featured' => $featured,
                'sort_order' => $sortByType[$type],
            ])->save();

            $ids[$slug] = $option->id;

            if ($type !== 'color') {
                $this->attachGeneratedMedia(
                    $option,
                    "showcase/options/{$slug}.svg",
                    $this->optionSvg($type, $en, $value),
                );
            }
        }

        return $ids;
    }

    private function seedDesigns(Customer $owner, array $optionIds, mixed $sprite): void
    {
        $records = [
            ['SAMT-001','samt-classic','كندورة السمت الكلاسيكية','Samt Classic Kandura','قطعة بيضاء أساسية لا تزول أناقتها','A timeless white essential','تصميم أبيض بقصة مستقيمة متوازنة وياقة إماراتية دائرية، مناسب للمناسبات والارتداء اليومي.','A clean white silhouette with an Emirati round collar for formal and everyday wear.','classic','مميز','Signature',369,'#F7F7F5',['white','japanese-spun-premium','round-emirati','standard-loose','hidden']],
            ['RAWAA-002','rawaa-signature','كندورة رواء الفاخرة','Rawaa Signature Kandura','فخامة هادئة في كل تفصيل','Quiet luxury in every detail','تصميم سكري بخامة تويبو وياقة سعودية مرتفعة وأكمام كبك وأزرار مغطاة بالقماش.','An off-white Toyobo design with a Saudi high neck, cuff sleeves and fabric-covered buttons.','formal','فاخر','Premium',419,'#F1E9D9',['off-white-cream','toyobo','high-neck-saudi','cuff-kabuk','visible-fabric-covered']],
            ['RIMAL-003','rimal-everyday','كندورة رمال اليومية','Rimal Everyday Kandura','راحة يومية بمظهر مرتب','Easy comfort, refined look','تصميم بيج يومي بخامة قطن مخلوط وياقة قميص كويتية وأزرار ظاهرة.','A warm beige everyday design in mixed cotton with a Kuwaiti shirt collar and visible buttons.','everyday','يومي','Everyday',299,'#CBB394',['warm-beige','mixed-cotton','shirt-collar-kuwaiti','standard-loose','visible-plastic']],
            ['LAYL-004','layl-formal','كندورة ليل الرسمية','Layl Formal Kandura','حضور رسمي بلون كحلي','A composed formal look','تصميم كحلي رسمي بصوف شتوي ناعم وياقة مرتفعة وأكمام كبك.','A navy formal design in fine winter wool with a high neck and cuff sleeves.','winter','رسمي','Formal',454,'#17263D',['navy-blue','fine-wool-winter','high-neck-saudi','cuff-kabuk','snap-button']],
            ['SAHAB-005','sahab-sky','كندورة سحاب السماوية','Sahab Sky Kandura','درجة هادئة بإطلالة منعشة','A calm, fresh colorway','تصميم سماوي خفيف بخامة ناعمة وياقة دائرية وأزرار مخفية.','A soft sky-blue colorway with a round collar and hidden placket.','summer','جديد','New',329,'#A9C7DE',['sky-blue','polyester-soft','round-emirati','standard-loose','hidden']],
            ['NAKH-006','nakheel-heritage','كندورة نخيل التراثية','Nakheel Heritage Kandura','تفصيل مستوحى من التراث','Heritage-inspired details','تصميم زيتوني مميز بياقة كلاسيكية مشقوقة وكبك نحيف.','An olive-green design with a split classic collar and slim cuffs.','signature','تراثي','Heritage',429,'#465B45',['olive-green','toyobo','split-classic','slim-cuff','visible-fabric-covered']],
            ['BURJ-007','burj-charcoal','كندورة برج التنفيذية','Burj Executive Kandura','أناقة عملية بتفاصيل دقيقة','Executive style, refined details','تصميم رمادي داكن بخامة سبن ياباني وياقة ماندارين بسيطة وأزرار مخفية.','A dark-grey Japanese spun design with a minimal mandarin collar and hidden placket.','formal','تنفيذي','Executive',439,'#55565B',['dark-grey','japanese-spun-premium','minimal-mandarin','slim-cuff','hidden']],
            ['DANA-008','dana-zafrani','كندورة دانة الزعفرانية','Dana Zafrani Kandura','لون دافئ بتفصيل مميز','A warm tone with character','تصميم زعفراني بخامة قطن مخلوط وياقة قميص وكبك بزرين.','A zafrani-toned mixed-cotton kandura with a shirt collar and double-button cuffs.','signature','مميز','Signature',389,'#E7D18B',['light-yellow-zafrani','mixed-cotton','shirt-collar-kuwaiti','double-button-cuff','visible-plastic']],
            ['FAJR-009','fajr-black','كندورة فجر السوداء','Fajr Black Kandura','بساطة سوداء بحضور قوي','A confident black essential','تصميم أسود بياقة سعودية مرتفعة وقصة بسيطة وأزرار مخفية.','A black kandura with a Saudi high neck, clean silhouette and hidden placket.','formal','كلاسيكي','Classic',349,'#171717',['black','polyester-soft','high-neck-saudi','standard-loose','hidden']],
            ['GHAYM-010','ghaym-grey','كندورة غيم الرمادية','Ghaym Grey Kandura','هدوء اللون وخفة القماش','Soft tone, easy movement','تصميم رمادي فاتح بخامة مزيج الكتان وياقة دائرية وأزرار ظاهرة.','A light-grey linen blend with a round collar and visible buttons.','summer','يومي','Everyday',319,'#D8D9D8',['light-grey','linen-blend','round-emirati','standard-loose','visible-plastic']],
        ];

        foreach ($records as $index => $row) {
            [$sku,$slug,$nameAr,$nameEn,$subtitleAr,$subtitleEn,$descriptionAr,$descriptionEn,$collection,$badgeAr,$badgeEn,$price,$color,$selected] = $row;

            $design = Design::withTrashed()->where('sku', $sku)->first();
            if ($design?->trashed()) {
                continue; // Do not resurrect a catalog design intentionally removed by an administrator.
            }
            if ($design && (int) $design->customer_id !== (int) $owner->id) {
                throw new RuntimeException("Showcase SKU [{$sku}] is already owned by a non-system customer.");
            }
            $isNew = ! $design;

            if ($isNew) {
                $design = Design::query()->create([
                    'customer_id' => $owner->id,
                    'size_id' => null,
                    'slug' => $slug,
                    'sku' => $sku,
                    'name' => ['ar' => $nameAr, 'en' => $nameEn],
                    'title' => ['ar' => $nameAr, 'en' => $nameEn],
                    'subtitle' => ['ar' => $subtitleAr, 'en' => $subtitleEn],
                    'eyebrow' => ['ar' => 'تصميم عرض تجريبي', 'en' => 'Showcase concept'],
                    'description' => ['ar' => $descriptionAr, 'en' => $descriptionEn],
                    'badge' => ['ar' => $badgeAr, 'en' => $badgeEn],
                    'collection' => $collection,
                    'total_price' => $price,
                    'meta_title' => ['ar' => $nameAr.' | Kandura', 'en' => $nameEn.' | Kandura'],
                    'meta_description' => ['ar' => $descriptionAr, 'en' => $descriptionEn],
                    'sort_order' => $index + 1,
                    'is_active' => false,
                    'is_public' => false,
                ]);
            }

            $selectedIds = array_values(array_filter(array_map(
                fn ($key) => $optionIds[$key] ?? null,
                $selected
            )));

            if (count($selectedIds) !== 5) {
                throw new RuntimeException("Showcase design [{$sku}] must resolve exactly five design options.");
            }

            if ($isNew) {
                $design->options()->sync($selectedIds);
            }

            $this->attachDesignMedia($design, $slug, $index, $sprite);
        }
    }

    private function optionDescription(string $type, string $en, string $ar): array
    {
        $copy = match ($type) {
            'color' => ['en' => "A {$en} colorway for a coordinated kandura look.", 'ar' => "درجة {$ar} تمنح الكندورة مظهراً متناسقاً."],
            'fabric' => ['en' => "{$en} fabric selection with its own feel and drape.", 'ar' => "خيار قماش {$ar} بملمس وانسيابية مميزين."],
            'collar' => ['en' => "{$en} neckline detail for the finish of your kandura.", 'ar' => "تفصيل {$ar} لتحديد شكل ياقة الكندورة."],
            'sleeve' => ['en' => "{$en} sleeve finish for your preferred fit.", 'ar' => "تشطيب كم {$ar} حسب الإطلالة التي تفضلها."],
            default => ['en' => "{$en} fastening detail for your kandura.", 'ar' => "تفصيل إغلاق {$ar} للكندورة."],
        };

        return $copy;
    }

    private function seedAdditionalDesigns(Customer $owner, array $optionIds, mixed $sprite): void
    {
        $manifestPath = database_path('seeders/data/showcase-designs-30.json.gz');

        if (! is_file($manifestPath)) {
            throw new RuntimeException('The additional showcase design manifest is missing.');
        }

        $compressed = file_get_contents($manifestPath);
        $json = is_string($compressed) ? gzdecode($compressed) : false;

        if (! is_string($json)) {
            throw new RuntimeException('The additional showcase design manifest could not be decompressed.');
        }

        $records = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($records) || count($records) !== 30) {
            throw new RuntimeException('The additional showcase design manifest must contain exactly 30 records.');
        }

        foreach ($records as $offset => $record) {
            $sku = (string) ($record['sku'] ?? '');
            $slug = (string) ($record['slug'] ?? '');

            if ($sku === '' || $slug === '' || ! isset($record['sprite_index'])) {
                throw new RuntimeException('An additional showcase design is missing its SKU, slug, or media index.');
            }

            $design = Design::withTrashed()->where('sku', $sku)->first();

            if ($design?->trashed()) {
                continue; // Never resurrect a record intentionally removed by an administrator.
            }

            if ($design && (int) $design->customer_id !== (int) $owner->id) {
                throw new RuntimeException("Showcase SKU [{$sku}] is already owned by a non-system customer.");
            }

            $slugOwner = Design::withTrashed()
                ->where('slug', $slug)
                ->when($design, fn ($query) => $query->where('id', '!=', $design->getKey()))
                ->first();

            if ($slugOwner) {
                throw new RuntimeException("Showcase slug [{$slug}] is already used by another design.");
            }

            $isNew = ! $design;
            $spriteIndex = (int) $record['sprite_index'];

            if ($spriteIndex < 10 || $spriteIndex > 39) {
                throw new RuntimeException("Showcase design [{$sku}] has an invalid sprite index.");
            }

            if ($isNew) {
                $selectedIds = [];

                foreach (($record['selected_options'] ?? []) as $optionSlug) {
                    if (! isset($optionIds[$optionSlug])) {
                        throw new RuntimeException("Showcase design [{$sku}] references unknown option [{$optionSlug}].");
                    }

                    $selectedIds[] = $optionIds[$optionSlug];
                }

                if (count($selectedIds) !== 5) {
                    throw new RuntimeException("Showcase design [{$sku}] must select exactly five design options.");
                }

                $name = $record['name'] ?? [];
                $description = $record['description'] ?? [];
                $title = $record['title'] ?? $name;
                $subtitle = $record['subtitle'] ?? null;
                $eyebrow = $record['eyebrow'] ?? [
                    'en' => 'Preview concept · not product photography',
                    'ar' => 'معاينة مفاهيمية — ليست تصويراً لمنتج فعلي',
                ];
                $badge = $record['badge'] ?? null;
                $metaTitle = $record['meta_title'] ?? null;
                $metaDescription = $record['meta_description'] ?? null;

                $design = Design::query()->create([
                    'customer_id' => $owner->id,
                    'size_id' => null,
                    'slug' => $slug,
                    'sku' => $sku,
                    'name' => $name,
                    'title' => $title,
                    'subtitle' => $subtitle,
                    'eyebrow' => $eyebrow,
                    'description' => $description,
                    'badge' => $badge,
                    'collection' => $record['collection'] ?? null,
                    'total_price' => $record['total_price'] ?? 0,
                    'meta_title' => is_array($metaTitle) ? $metaTitle : [
                        'en' => (string) ($metaTitle ?? ($title['en'] ?? $sku)) . ' | Kandura',
                        'ar' => (string) ($title['ar'] ?? $name['ar'] ?? $sku) . ' | Kandura',
                    ],
                    'meta_description' => is_array($metaDescription) ? $metaDescription : [
                        'en' => (string) ($metaDescription ?? ($description['en'] ?? '')),
                        'ar' => (string) ($description['ar'] ?? ''),
                    ],
                    'sort_order' => 11 + $offset,
                    'is_active' => false,
                    'is_public' => false,
                ]);

                $design->options()->sync($selectedIds);
            }

            $this->attachDesignMedia($design, $slug, $spriteIndex, $sprite);
        }
    }

    private function attachDesignMedia(Design $design, string $slug, int $spriteIndex, mixed $sprite): void
    {
        if (! preg_match('/^[a-z0-9-]+$/', $slug) || $spriteIndex < 0 || $spriteIndex > 39) {
            throw new RuntimeException("Invalid showcase media identity for [{$slug}].");
        }

        if (! function_exists('imagecrop') || ! function_exists('imagewebp')) {
            throw new RuntimeException('GD image cropping and WebP encoding support are required for showcase media.');
        }

        if (imagesx($sprite) !== 1024 || imagesy($sprite) !== 1280) {
            throw new RuntimeException('Unexpected showcase sprite dimensions.');
        }

        $primaryPath = "showcase/designs/{$slug}-primary.webp";
        $detailPath = "showcase/designs/{$slug}-detail.webp";
        $managedPaths = [
            "showcase/designs/{$slug}.svg",
            "showcase/designs/{$slug}.webp",
            "showcase/designs/{$slug}-primary.svg",
            "showcase/designs/{$slug}-detail.svg",
            $primaryPath,
            $detailPath,
        ];

        $existing = $design->media()->get();
        $hasUnmanagedMedia = $existing->contains(
            fn (Media $media) => ! in_array($media->file_path, $managedPaths, true)
        );

        if ($hasUnmanagedMedia) {
            return; // Never replace, mix with, or override administrator-managed media.
        }

        foreach ($existing as $media) {
            if (in_array($media->file_path, [$primaryPath, $detailPath], true)) {
                continue;
            }

            // Remove only media paths historically created by this showcase seeder.
            Storage::disk($media->storageDisk())->delete($media->file_path);
            $media->delete();
        }

        $existingPaths = $design->media()->pluck('file_path')->all();
        $images = [
            ['primary', $spriteIndex, $primaryPath],
            ['detail', $spriteIndex + 40, $detailPath],
        ];

        foreach ($images as [$kind, $imageIndex, $mediaPath]) {
            if (in_array($mediaPath, $existingPaths, true)) {
                continue;
            }

            $cellSize = 128;
            $columns = 8;
            $x = ($imageIndex % $columns) * $cellSize;
            $y = intdiv($imageIndex, $columns) * $cellSize;
            $cropped = imagecrop($sprite, [
                'x' => $x,
                'y' => $y,
                'width' => $cellSize,
                'height' => $cellSize,
            ]);

            if (! $cropped) {
                throw new RuntimeException("Unable to crop {$kind} preview for showcase design [{$slug}].");
            }

            ob_start();

            try {
                $encoded = imagewebp($cropped, null, 82);
                $content = ob_get_contents();
            } finally {
                ob_end_clean();
                imagedestroy($cropped);
            }

            if (
                ! $encoded
                || ! is_string($content)
                || strlen($content) < 12
                || substr($content, 0, 4) !== 'RIFF'
                || substr($content, 8, 4) !== 'WEBP'
            ) {
                throw new RuntimeException("Unable to encode {$kind} preview for showcase design [{$slug}].");
            }

            $this->writeMedia($design, $mediaPath, $content, 'image/webp');
            $existingPaths[] = $mediaPath;
        }
    }

    private function attachGeneratedMedia(DesignOption $option, string $path, string $svg): void
    {
        if (! $option->media()->exists()) {
            $this->writeMedia($option, $path, $svg, 'image/svg+xml');
        }
    }

    private function writeMedia(Model $model, string $path, string $content, string $mime): void
    {
        [$disk, $visibility] = resolve_showcase_media_storage();
        if (! Storage::disk($disk)->put($path, $content)) {
            throw new RuntimeException("Unable to write showcase media [{$path}] to disk [{$disk}].");
        }

        $model->media()->create([
            'file_name' => basename($path),
            'file_path' => $path,
            'mime_type' => $mime,
            'file_type' => 'image',
            'file_size' => strlen($content),
            'disk' => $disk,
            'visibility' => $visibility,
        ]);
    }

    private function designSvg(string $color, mixed $name): string
    {
        $safeColor = preg_match('/^#[0-9A-Fa-f]{6}$/', $color) ? $color : '#F5F0E8';

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 800"><defs><linearGradient id="bg" x2="1" y2="1"><stop stop-color="#FBF8F2"/><stop offset="1" stop-color="#E8DFD1"/></linearGradient><linearGradient id="cloth" x2="1"><stop stop-color="'.$safeColor.'"/><stop offset="0.5" stop-color="'. $safeColor .'"/><stop offset="1" stop-color="#7D7D7D" stop-opacity=".14"/></linearGradient></defs><rect width="640" height="800" rx="34" fill="url(#bg)"/><circle cx="500" cy="120" r="90" fill="#fff" opacity=".3"/><path d="M245 120 Q320 80 395 120 L430 190 L475 250 L450 320 L425 310 L430 700 Q320 750 210 700 L215 310 L190 320 L165 250 L210 190Z" fill="url(#cloth)" stroke="#8B8378" stroke-opacity=".3" stroke-width="3"/><path d="M245 122 Q320 145 395 122 L375 180 Q320 204 265 180Z" fill="#F8F5EF" stroke="#9F9688" stroke-opacity=".4" stroke-width="3"/><path d="M320 180 L320 700" stroke="#8A8175" stroke-opacity=".3" stroke-width="2"/><path d="M306 190 L334 190" stroke="#8A8175" stroke-opacity=".35" stroke-width="3"/><path d="M210 260 L165 455 M430 260 L475 455" stroke="#8A8175" stroke-opacity=".18" stroke-width="2"/><rect x="236" y="718" width="168" height="14" rx="7" fill="#8B8378" opacity=".18"/></svg>';
    }

    private function optionSvg(string $type, string $label, array $value): string
    {
        $hex = $value['hex'] ?? '#D8D0C3';
        if (! preg_match('/^#[0-9A-Fa-f]{6}$/', $hex)) {
            $hex = '#D8D0C3';
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 480 320"><rect width="480" height="320" rx="24" fill="#F7F3EC"/><rect x="26" y="26" width="428" height="268" rx="18" fill="#fff"/><rect x="54" y="58" width="116" height="116" rx="58" fill="'.$hex.'"/><path d="M220 70 H415 M220 100 H390 M220 130 H360" stroke="#D8D0C3" stroke-width="10" stroke-linecap="round"/><path d="M54 218 H415" stroke="#E8E1D6" stroke-width="3"/><text x="240" y="258" text-anchor="middle" font-family="Arial,sans-serif" font-size="20" fill="#293A32">'.htmlspecialchars($type.' · '.$label, ENT_QUOTES, 'UTF-8').'</text></svg>';
    }
}
