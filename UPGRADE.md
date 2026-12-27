# Upgrade Guide

## From 3.x to 4.0.0

4.0.0 requires **PHP 8.5** and runs on 8.6, with Symfony 7.4 or 8. On PHP 8.2 to 8.4, stay on the 3.1 line
(`^3.1`): it still gets fixes. `MediaManager` has the same methods and gives the same results.

### The picker trees stay

3.1.0 announced the removal of `Tree`, `ImageTree`, `DocumentTree`, `getRedactorImageTree()` and
`getRedactorDocumentTree()`. They stay, and are no longer deprecated. Two changes in what they give:

- `path`, on the folders of an `ImageTree`, starts at the library root (`photos/2024/`). It was the absolute path
  on the server: add your own root if you read a file with it.
- An extension in capitals counts as the same in small letters: `PHOTO.JPG` moves from the documents to the
  images.

A subclass of `Tree` must declare the same types: `: static` on the setters, `: bool` on `tree()`,
`checkFileType(string $ext)`.

### Also in 4.0.0

- The value objects are `readonly` classes. Nothing changes for code that reads them.
- `declare(strict_types=1)` in every file. It applies to the package's own code: how your code calls it
  does not change.
- PHPUnit 13 for the package's own tests.

## From 2.x to 3.0.0

- **Uploads are checked on the stored extension and the bytes.** The browser's mime type no longer lets a file in: list every extension you accept in `extsImage` / `extsDocument` (add `jfif` if your users drop those), and expect the new `MEDIAMANAGER_ERROR_UPLOAD_EXTENSION` key (`%ext%`, `%mime%`) in your translations.
- **`isProtected(string $folder, string $fileName)`** takes the folder, like `protectImage()`; the one-argument form is gone.
- **Backups moved** from `<protectPath>/<name>` to `<protectPath>/<relative path>`: run `vendor/bin/migrate-protect` once per library (see *Watermarking*). Until then `unprotectImage()` answers `MEDIAMANAGER_ERROR_PROTECT_ORIGINAL_NOT_FOUND` for the old slots and `protectImage()` would back the watermarked file up as if it were pristine.
- `decodePath()` keeps a `+` as a plus (`rawurldecode`); `renameFolder()` refuses a name holding `/`, `\` or `[-]`; `isSystemFolder()` ignores case; a missing root folder makes `getFilesystem()` / `getStats()` answer empty results carrying `MEDIAMANAGER_ERROR_ROOT_NOT_FOUND` instead of throwing (`getFilesystem()` now always has an `errors` key).

## From 1.x to 2.0.0

`JDZ\MediaManager\Upload` is gone — its work is done by `MediaManager::upload()`, which takes an explicit target folder, enforces library quotas and returns an `UploadResult` instead of throwing. `Tree/` is unchanged.

