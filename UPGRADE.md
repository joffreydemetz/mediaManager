# Upgrade Guide

## From 3.x to 4.0.0

4.0.0 requires **PHP 8.5**. Until you move, stay on `^3.1`: 3.1.0 runs on PHP 8.2 to 8.6 without a deprecation and keeps receiving fixes on the `3.1` branch.

### Requirements

- PHP 8.5 or higher, with `gd` and `fileinfo`.
- Symfony components `^7.4.27 || ^8.0` (filesystem `^7.4.23 || ^8.0`).
- PHPUnit 13 for the test suite.

### Strict types

Every file declares `strict_types=1` (12 of 15 did; the three left were the `Tree` classes, which go).

### Removed

- The `JDZ\MediaManager\Tree` namespace (`Tree`, `ImageTree`, `DocumentTree`) and `MediaManager::getRedactorImageTree()` / `getRedactorDocumentTree()`. Use `getTree()` for a folder tree and `getSelectorList()` for a picker.

### Changed

- Every method declares its parameter and return types.
## From 2.x to 3.0.0

- **Uploads are checked on the stored extension and the bytes.** The browser's mime type no longer lets a file in: list every extension you accept in `extsImage` / `extsDocument` (add `jfif` if your users drop those), and expect the new `MEDIAMANAGER_ERROR_UPLOAD_EXTENSION` key (`%ext%`, `%mime%`) in your translations.
- **`isProtected(string $folder, string $fileName)`** takes the folder, like `protectImage()`; the one-argument form is gone.
- **Backups moved** from `<protectPath>/<name>` to `<protectPath>/<relative path>`: run `vendor/bin/migrate-protect` once per library (see *Watermarking*). Until then `unprotectImage()` answers `MEDIAMANAGER_ERROR_PROTECT_ORIGINAL_NOT_FOUND` for the old slots and `protectImage()` would back the watermarked file up as if it were pristine.
- `decodePath()` keeps a `+` as a plus (`rawurldecode`); `renameFolder()` refuses a name holding `/`, `\` or `[-]`; `isSystemFolder()` ignores case; a missing root folder makes `getFilesystem()` / `getStats()` answer empty results carrying `MEDIAMANAGER_ERROR_ROOT_NOT_FOUND` instead of throwing (`getFilesystem()` now always has an `errors` key).

## From 1.x to 2.0.0

`JDZ\MediaManager\Upload` is gone — its work is done by `MediaManager::upload()`, which takes an explicit target folder, enforces library quotas and returns an `UploadResult` instead of throwing. `Tree/` is unchanged.

