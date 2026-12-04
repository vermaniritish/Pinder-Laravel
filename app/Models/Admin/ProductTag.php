<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;

class ProductTag extends Model
{
    protected $table = 'product_tags';

    protected $fillable = ['name'];

    public static function resolveIds(array $names)
    {
        $ids = [];
        $seen = [];

        foreach ($names as $value) {
            $name = trim($value);
            if ($name === '') {
                continue;
            }

            $key = strtolower($name);
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $tag = static::firstOrCreate(['name' => $name]);
            $ids[] = (int) $tag->id;
        }

        return $ids;
    }

    public static function namesFor($storedTags)
    {
        if (is_string($storedTags)) {
            $decodedTags = json_decode($storedTags, true);
            $storedTags = is_array($decodedTags) ? $decodedTags : explode(',', $storedTags);
        }

        if (!is_array($storedTags) || empty($storedTags)) {
            return [];
        }

        $tagIds = array_values(array_filter($storedTags, function ($tag) {
            return is_int($tag) || (is_string($tag) && ctype_digit($tag));
        }));
        $namesById = $tagIds
            ? static::whereIn('id', $tagIds)->pluck('name', 'id')->all()
            : [];

        return array_values(array_map(function ($tag) use ($namesById) {
            $tagId = (int) $tag;

            return isset($namesById[$tagId]) ? $namesById[$tagId] : (string) $tag;
        }, $storedTags));
    }
}
