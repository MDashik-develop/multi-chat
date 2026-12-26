<?php

namespace App\Services;

use Illuminate\Support\Str;

/** Pictures found while looking things up. The AI sees a short name for each, never the link. */
class AiImages
{
    /** How shops name these fields, in lower case and without separators. */
    private const NAME_KEYS = ['title', 'name', 'productname', 'producttitle', 'itemname'];

    private const SKU_KEYS = ['sku', 'productsku', 'skucode', 'productcode', 'itemcode'];

    /** What a customer may be asked to pay. Purchase prices must never be added: captions are sent to customers. */
    private const PRICE_KEYS = ['price', 'sellingprice', 'saleprice', 'regularprice', 'offerprice', 'discountprice', 'discountedprice', 'finalprice', 'mrp'];

    /** Where an answer about a single product may hold it. */
    private const WRAPPER_KEYS = ['data', 'product', 'item', 'result'];

    /** @var array<string, string> */
    private array $urls = [];

    /** @var array<string, string> What each picture shows */
    private array $about = [];

    /** @var array<string, string> What the customer reads below each picture */
    private array $captions = [];

    public static function isImageUrl(mixed $value): bool
    {
        return is_string($value) && preg_match('~^https://\S+\.(jpe?g|png|webp)(\?\S*)?$~i', $value) === 1;
    }

    public function name(string $url): string
    {
        $name = array_search($url, $this->urls, true) ?: 'img_'.(count($this->urls) + 1);
        $this->urls[$name] = $url;

        return $name;
    }

    public function url(string $name): ?string
    {
        return $this->urls[strtolower($name)] ?? null;
    }

    public function about(string $name): string
    {
        return $this->about[strtolower($name)] ?? '';
    }

    /** Empty when the product's name is not known. */
    public function caption(string $name): string
    {
        return $this->captions[strtolower($name)] ?? '';
    }

    /** Remembers, for every picture in a result, the product it belongs to. The first description of a picture stays. */
    public function learnFrom(mixed $result): void
    {
        $this->learnFromLists($result, onlyNamed: true);
        $this->describe($this->singleProduct($result)); // its lists hold variants or pictures, not products
        $this->learnFromLists($result);
        $this->describe($result);
    }

    private function singleProduct(mixed $result): ?array
    {
        if (! is_array($result) || $this->field($result, self::NAME_KEYS) !== null) {
            return is_array($result) ? $result : null;
        }

        foreach (self::WRAPPER_KEYS as $key) {
            if ($product = $this->singleProduct($result[$key] ?? null)) {
                return $product;
            }
        }

        return null;
    }

    private function learnFromLists(mixed $part, bool $onlyNamed = false): void
    {
        if (! is_array($part)) {
            return;
        }

        // The outermost list holds the products; lists inside one are its variants or extra pictures.
        foreach ($part as $child) {
            if (! array_is_list($part) || ! is_array($child)) {
                $this->learnFromLists($child, $onlyNamed);
            } elseif (! $onlyNamed || $this->field($child, self::NAME_KEYS) !== null) {
                $this->describe($child);
            }
        }
    }

    private function describe(mixed $product): void
    {
        if (! is_array($product)) {
            return;
        }

        $facts = $this->withoutPictures($product);

        if ($facts === []) {
            return;
        }

        $title = $this->field($facts, self::NAME_KEYS);
        $price = $this->price($facts);

        foreach (array_diff($this->picturesIn($product), array_keys($this->about)) as $picture) {
            // Without a code of its own, a product goes by the codes of its variants.
            $sku = $this->field($facts, self::SKU_KEYS)
                ?? (($codes = $this->variantCodes($product, $picture)) ? ['sku' => Str::limit(implode(', ', $codes), 200)] : null);

            // First, so that a long description cannot push them out.
            $important = [...($title ?? []), ...($sku ?? []), ...($this->field($facts, self::PRICE_KEYS) ?? [])];
            $this->about[$picture] = Str::limit((string) json_encode($important + $facts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 600);

            if ($title !== null) {
                $this->captions[$picture] = implode(' | ', array_filter([
                    Str::limit((string) reset($title), 150),
                    $sku ? 'SKU: '.Str::limit((string) reset($sku), 100) : null,
                    $price,
                ]));
            }
        }
    }

    /** @return list<string> */
    private function picturesIn(array $part): array
    {
        $pictures = [];
        array_walk_recursive($part, function (mixed $value) use (&$pictures): void {
            if (is_string($value) && isset($this->urls[$value])) {
                $pictures[] = $value;
            }
        });

        return array_values(array_unique($pictures));
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, int|float|string>|null The field with its original key
     */
    private function field(array $product, array $keys): ?array
    {
        foreach ($keys as $wanted) {
            foreach ($product as $key => $value) {
                if ($this->plain($key) === $wanted && (is_string($value) || is_numeric($value)) && $value !== '') {
                    return [$key => $value];
                }
            }
        }

        return null;
    }

    private function plain(int|string $key): string
    {
        return (string) preg_replace('/[^a-z0-9]/', '', strtolower((string) $key));
    }

    /**
     * The code of the variant in the picture, or of all variants when the picture shows the product.
     *
     * @return list<string>
     */
    private function variantCodes(array $product, string $picture): array
    {
        $all = $shown = [];
        $walk = function (array $part) use (&$walk, &$all, &$shown, $picture): void {
            foreach (array_filter($part, is_array(...)) as $child) {
                if ($code = $this->field($child, self::SKU_KEYS)) {
                    $all[] = (string) reset($code);

                    if (in_array($picture, $this->picturesIn($child), true)) {
                        $shown[] = (string) reset($code);
                    }
                }
                $walk($child);
            }
        };
        $walk($product);

        return array_values(array_unique($shown ?: $all));
    }

    /** Null unless there is exactly one price it could be: a wrong price is worse than none. */
    private function price(array $facts): ?string
    {
        $prices = [];
        $isDiscounted = false;
        array_walk_recursive($facts, function (mixed $value, int|string $key) use (&$prices, &$isDiscounted): void {
            $key = $this->plain($key);

            if (in_array($key, self::PRICE_KEYS, true)) {
                $prices[] = is_numeric($value) ? (float) $value : 0.0;
            } elseif (str_contains($key, 'discount') && ! in_array($value, [false, 'false'], true) && ! (is_numeric($value) && (float) $value === 0.0)) {
                $isDiscounted = true;
            }
        });
        $prices = array_values(array_unique($prices));

        if ($isDiscounted || count($prices) !== 1 || $prices[0] <= 0) {
            return null;
        }

        $amount = number_format($prices[0], floor($prices[0]) === $prices[0] ? 0 : 2);

        return strtr($amount, ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯']).' টাকা';
    }

    private function withoutPictures(array $product): array
    {
        $facts = array_map(fn (mixed $value): mixed => is_array($value) ? $this->withoutPictures($value) : $value, $product);

        return array_filter($facts, fn (mixed $value): bool => $value !== [] && ! (is_string($value) && isset($this->urls[$value])));
    }
}
