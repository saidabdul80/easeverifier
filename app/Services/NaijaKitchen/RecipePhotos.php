<?php

namespace App\Services\NaijaKitchen;

use App\Models\NaijaKitchenRecipe;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Dish photos uploaded in the admin. Each one is saved in the two sizes the app uses, under a new
 * name every time, so phones can keep a copy for ever and still pick up a replacement.
 */
class RecipePhotos
{
    public const FOLDER = 'naija-kitchen/photos';

    /** Large size for the recipe page, small size for lists. */
    private const SIZES = ['' => [720, 480], '-s' => [240, 240]];

    public function replace(NaijaKitchenRecipe $recipe, UploadedFile $file, ?string $credit): void
    {
        $image = $this->open($file);
        $name = $recipe->recipe_id.'-'.Str::lower(Str::random(8));

        foreach (self::SIZES as $suffix => [$width, $height]) {
            Storage::disk('local')->put(self::FOLDER."/{$name}{$suffix}.webp", $this->webp($this->cover($image, $width, $height)));
        }

        $old = $recipe->photo;
        $recipe->forceFill(['photo' => $name, 'photo_credit' => $credit ?: null])->save();
        $this->delete($old);
    }

    public function remove(NaijaKitchenRecipe $recipe): void
    {
        $old = $recipe->photo;
        $recipe->forceFill(['photo' => null, 'photo_credit' => null])->save();
        $this->delete($old);
    }

    public static function path(string $file): string
    {
        return self::FOLDER.'/'.$file;
    }

    private function delete(?string $name): void
    {
        if ($name) {
            Storage::disk('local')->delete(array_map(fn (string $suffix): string => self::FOLDER."/{$name}{$suffix}.webp", array_keys(self::SIZES)));
        }
    }

    private function open(UploadedFile $file): GdImage
    {
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if (! $image) {
            throw new RuntimeException('That file is not a photo we can read.');
        }

        // Phone photos are often stored sideways with a note saying which way is up
        $turn = [3 => 180, 6 => -90, 8 => 90][function_exists('exif_read_data') ? (@exif_read_data($file->getRealPath())['Orientation'] ?? 1) : 1] ?? 0;

        return $turn ? imagerotate($image, $turn, 0) : $image;
    }

    /**
     * Fill the size exactly, cutting the edges off evenly.
     */
    private function cover(GdImage $image, int $width, int $height): GdImage
    {
        $sourceWidth = imagesx($image);
        $sourceHeight = imagesy($image);
        $scale = max($width / $sourceWidth, $height / $sourceHeight);
        $cropWidth = (int) round($width / $scale);
        $cropHeight = (int) round($height / $scale);

        $canvas = imagecreatetruecolor($width, $height);
        imagecopyresampled($canvas, $image, 0, 0, intdiv($sourceWidth - $cropWidth, 2), intdiv($sourceHeight - $cropHeight, 2), $width, $height, $cropWidth, $cropHeight);

        return $canvas;
    }

    private function webp(GdImage $image): string
    {
        ob_start();
        imagewebp($image, null, 70);

        return (string) ob_get_clean();
    }
}
