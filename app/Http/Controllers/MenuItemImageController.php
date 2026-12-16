<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Models\MenuItemImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MenuItemImageController extends Controller
{
    /**
     * Dropzone target for the CREATE form, where the menu item doesn't
     * exist yet. Files land in a per-draft temp folder and are attached
     * to the item once the main form is submitted (see
     * MenuItemController::store()).
     */
    public function storeTemp(Request $request, string $draftToken)
    {
        $request->validate([
            'file' => ['required', 'image', 'max:4096'],
        ]);

        $this->assertValidToken($draftToken);

        $path = $request->file('file')->store("menu-items/temp/{$draftToken}", 'public');

        return response()->json([
            'path'     => $path,
            'filename' => basename($path),
            'url'      => Storage::disk('public')->url($path),
        ]);
    }

    /**
     * Remove a temp image before the item has been created.
     */
    public function destroyTemp(Request $request, string $draftToken, string $filename)
    {
        $this->assertValidToken($draftToken);

        // basename() so a crafted filename can never point outside the draft folder.
        $path = "menu-items/temp/{$draftToken}/" . basename($filename);

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        return response()->json(['deleted' => true]);
    }

    /**
     * Dropzone target for the EDIT form, where the item already exists -
     * uploads are saved immediately as real gallery images.
     *
     * The item row is locked while we decide "is there a cover yet?" and
     * "what is the next sort_order?", so two uploads arriving together can
     * never both become the cover or share the same position.
     */
    public function store(Request $request, MenuItem $menuItem)
    {
        $request->validate([
            'file' => ['required', 'image', 'max:4096'],
        ]);

        $path = $request->file('file')->store("menu-items/{$menuItem->id}", 'public');

        $image = DB::transaction(function () use ($menuItem, $path) {
            MenuItem::whereKey($menuItem->id)->lockForUpdate()->first();

            // "No cover yet" (not "no images yet"), so a dish that somehow ended up
            // with photos but no cover gets one on its next upload.
            $hasCover = $menuItem->images()->where('is_primary', true)->exists();

            return $menuItem->images()->create([
                'path'       => $path,
                'sort_order' => ((int) $menuItem->images()->max('sort_order')) + 1,
                'is_primary' => ! $hasCover,
            ]);
        });

        return response()->json([
            'id'         => $image->id,
            'url'        => $image->url,
            'is_primary' => (bool) $image->is_primary,
        ]);
    }

    /**
     * Delete a real gallery image. If it was the cover image, promote
     * the next one automatically so the dish never ends up coverless
     * while other images remain - and tell the page which one it is.
     */
    public function destroy(MenuItemImage $image)
    {
        $menuItem   = $image->menuItem;
        $wasPrimary = $image->is_primary;
        $path       = $image->path;
        $newPrimaryId = null;

        DB::transaction(function () use ($image, $menuItem, $wasPrimary, &$newPrimaryId) {
            $image->delete();

            if ($wasPrimary) {
                $next = $menuItem->images()->orderBy('sort_order')->orderBy('id')->first();
                $next?->update(['is_primary' => true]);
                $newPrimaryId = $next?->id;
            }
        });

        Storage::disk('public')->delete($path);

        return response()->json([
            'deleted'        => true,
            'new_primary_id' => $newPrimaryId,
        ]);
    }

    /**
     * Set an image as the dish's cover/primary photo.
     * Exactly one cover per dish: everything else is switched off first.
     */
    public function makePrimary(MenuItemImage $image)
    {
        DB::transaction(function () use ($image) {
            $image->menuItem->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });

        return response()->json(['ok' => true, 'id' => $image->id]);
    }

    /**
     * Persist new drag-and-drop order from the edit page.
     * Expects: { order: [imageId, imageId, ...] }
     */
    public function reorder(Request $request, MenuItem $menuItem)
    {
        $data = $request->validate([
            'order'   => ['required', 'array'],
            'order.*' => ['integer', 'exists:menu_item_images,id'],
        ]);

        DB::transaction(function () use ($data, $menuItem) {
            foreach ($data['order'] as $index => $imageId) {
                MenuItemImage::where('id', $imageId)
                    ->where('menu_item_id', $menuItem->id)
                    ->update(['sort_order' => $index]);
            }
        });

        return response()->json(['ok' => true]);
    }

    /**
     * Draft tokens are just UUIDs used to namespace temp uploads - this
     * blocks path traversal via a malformed token in the URL.
     */
    protected function assertValidToken(string $token): void
    {
        abort_unless(Str::isUuid($token), 422, 'Invalid draft token.');
    }
}