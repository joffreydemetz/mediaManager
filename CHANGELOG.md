# Changelog

## 4.0.0 — 2026-12-27

PHP >= 8.5, tested on 8.5 and 8.6, with Symfony 7.4 and 8. The 3.1 line stays open for fixes on PHP 8.2 to
8.4. How to move: [UPGRADE.md](UPGRADE.md).

- **Kept**: the `Tree` classes, `getRedactorImageTree()` and `getRedactorDocumentTree()`. 3.1.0 announced
  their removal, but the pickers of two sites are built on them. They are no longer deprecated.
- **Security**: the folders of `ImageTree` carry their `path` from the library root. It was the absolute path
  on the server, which the picker sent to the browser.
- **Fixed**: `ImageTree` lists `PHOTO.JPG`; an extension in capitals was taken for a document, by
  `DocumentTree` too.
- **Changed**: the value objects are `readonly` classes, the setters of the trees declare `: static`, and the
  unused `Tree::$tree` is gone.
- Symfony 8 is accepted: http-foundation from 8.2.2, filesystem from 8.1.11 (earlier releases have security
  advisories).
- `imagine/imagine` from 1.6: earlier releases call what PHP 8.5 deprecates.
- `declare(strict_types=1)` in every file; PHPUnit 13.

## 3.1.0 — 2026-12-20

PHP 8.2 to 8.6 compatibility; still `php >=8.2`. Read [UPGRADE.md](UPGRADE.md) for what 4.0.0 changes.

- An upload whose client file name holds a NUL byte is refused (`MEDIAMANAGER_ERROR_INVALID_PATH`). `SplFileInfo` threw a `ValueError` on it, on every PHP version.
- `createFolder()` takes one segment as the name, like `renameFolder()`: a `/`, `\`, `[-]`, `.` or `..` is `MEDIAMANAGER_ERROR_INVALID_PATH`. A slash used to create the nested folders, `..` to answer "already exists".
- Without ext-exif, an oversized upload is resized (not turned upright). Imagine's EXIF reader threw without the extension, and the resize was skipped with it.
- A `MediaConfig` built with its constructor and a `protectPath` ending in `/`: removing the last backup no longer removes the protect folder itself.
- `createFolder()`, `renameFolder()` and `renameFile()` also trim the form feed `\f` of a name, on every PHP version (PHP 8.6's `trim()` does, 8.2–8.5 did not).
- `DocumentTree`: presentations (`ppt`, `pptx`, `odp`) get the `ppt` icon (they had the spreadsheet one); the internal `tree()` returns whether the list holds an entry.
- Watermarking: `applyMask()` called with its one argument (Imagine ignored the second); same pixels.
- Deprecated, removed in 4.0.0: the `Tree` namespace (`Tree`, `ImageTree`, `DocumentTree`) and `getRedactorImageTree()` / `getRedactorDocumentTree()`, which have no consumer.
- composer.json requires `ext-gd` and `ext-fileinfo`, suggests `ext-exif`; symfony/http-foundation `^7.4.27` (the advisories of 2026).
- Docblocks on every class and method; README: the PHP requirement, `createFolder()` names, the path rules, the trees' server paths.
- PHPUnit fails on a deprecation.

## 3.0.1 — 2026-12-18

- **Security**: a folder path holding `://` escaped the root on symfony/filesystem 7.4.22 and earlier (CVE-2026-135803): `PathResolver` refuses a colon in a folder path and any `..` left after canonicalisation, and symfony/filesystem is required at `^7.4.23`; a NUL byte in a folder or file name is refused (PHP 8.6 file functions throw on it).

## 3.0.0 — 2026-10-11

- Uploads are accepted on the stored extension (`exts*` lists) and the mime `finfo` reads off the bytes, never on the announced mime (new `MEDIAMANAGER_ERROR_UPLOAD_EXTENSION`; `jfif` stored as `jpg`).
- Protect backups are filed under the file's relative path and follow renames, moves and deletes; `isProtected(folder, file)`; `bin/migrate-protect` for the 2.x flat slots.
- `decodePath()` keeps `+`; `renameFolder()` refuses separators; the system-folder guard ignores case; a missing root answers `MEDIAMANAGER_ERROR_ROOT_NOT_FOUND` instead of throwing.

## 2.0.1 — 2026-10-10

- A system folder spelled `photos/../pages` or `./pages` could be renamed, moved or deleted: the guard judges where the path lands.

## 2.0.0 — 2026-08-05

- `Upload` replaced by `MediaManager::upload()` (explicit target folder, library quotas, `UploadResult`); the manager layer.

## 1.0.0 — 2026-07-11

- Initial release, from Callisto.
