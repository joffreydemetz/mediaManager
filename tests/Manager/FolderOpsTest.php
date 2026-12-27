<?php

declare(strict_types=1);

namespace JDZ\MediaManager\Tests\Manager;

use JDZ\MediaManager\Manager\MediaManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FolderOpsTest extends TestCase
{
    use ManagerFixture;

    // -- structural guard -----------------------------------------------------

    public static function disguisedStructuralFolderProvider(): array
    {
        return [
            'rename a system folder reached through ..' => [
                static fn(MediaManager $manager) => $manager->renameFolder('photos/../pages', 'x'),
                'MEDIAMANAGER_ERROR_ROOT_FOLDERS_CANNOT_BE_CHANGED',
                'pages',
            ],
            'rename a system folder reached through .' => [
                static fn(MediaManager $manager) => $manager->renameFolder('./pages', 'x'),
                'MEDIAMANAGER_ERROR_ROOT_FOLDERS_CANNOT_BE_CHANGED',
                'pages',
            ],
            'move a system folder reached through ..' => [
                static fn(MediaManager $manager) => $manager->moveFolder('photos/../pages', 'empty'),
                'MEDIAMANAGER_ERROR_ROOT_FOLDERS_CANNOT_BE_CHANGED',
                'pages',
            ],
            'delete an empty system folder reached through ..' => [
                static fn(MediaManager $manager) => $manager->deleteFolder('photos/../empty'),
                'MEDIAMANAGER_ERROR_ROOT_FOLDERS_CANNOT_BE_CHANGED',
                'empty',
            ],
            'delete the root reached through ..' => [
                static fn(MediaManager $manager) => $manager->deleteFolder('photos/..'),
                'MEDIAMANAGER_ERROR_ROOT_CANNOT_BE_CHANGED',
                '',
            ],
            'rename the root reached through ..' => [
                static fn(MediaManager $manager) => $manager->renameFolder('photos/..', 'x'),
                'MEDIAMANAGER_ERROR_ROOT_CANNOT_BE_CHANGED',
                '',
            ],
        ];
    }

    #[DataProvider('disguisedStructuralFolderProvider')]
    public function testStructuralFoldersAreJudgedByWhereThePathLands(\Closure $operation, string $key, string $untouched): void
    {
        $result = $operation($this->manager(['systemFolders' => ['pages', 'empty']]));

        $this->assertFalse($result->isSuccess());
        $this->assertSame($key, $result->key);
        $this->assertDirectoryExists($this->rootPath($untouched));
    }

    // -- create ---------------------------------------------------------------

    public function testCreateAtTheRoot(): void
    {
        $result = $this->manager()->createFolder('', 'nouveau');

        $this->assertTrue($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_SUCCESS_DIRCREATE', $result->key);
        $this->assertSame('nouveau', $result->get('folder'));
        $this->assertDirectoryExists($this->rootPath('nouveau'));
    }

    public function testCreateInsideAFolder(): void
    {
        $result = $this->manager()->createFolder('photos', '2025');

        $this->assertTrue($result->isSuccess());
        $this->assertSame('photos/2025', $result->get('folder'));
        $this->assertDirectoryExists($this->rootPath('photos/2025'));
    }

    public function testCreateWithoutANameFails(): void
    {
        $result = $this->manager()->createFolder('', '  ');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_ENTER_FOLDER_NAME', $result->key);
    }

    public function testCreateOverAnExistingFolderFails(): void
    {
        $result = $this->manager()->createFolder('', 'photos');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_DESTINATION_FOLDER_ALREADY_EXISTS', $result->key);
    }

    public function testCreateRefusesToEscape(): void
    {
        $result = $this->manager()->createFolder('..', 'evil');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_INVALID_PATH', $result->key);
        $this->assertDirectoryDoesNotExist($this->baseDir . '/evil');
    }

    public static function nameWithASeparatorProvider(): array
    {
        return [
            'slash' => ['a/b'],
            'backslash' => ['a\\b'],
            'wire separator' => ['a[-]b'],
            'dot dot' => ['..'],
        ];
    }

    /** 3.1.0: one segment, like renameFolder() (a slash used to create the nested folders) */
    #[DataProvider('nameWithASeparatorProvider')]
    public function testCreateRefusesANameHoldingASeparator(string $name): void
    {
        $result = $this->manager()->createFolder('photos', $name);

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_INVALID_PATH', $result->key);
        $this->assertDirectoryDoesNotExist($this->rootPath('photos/a'));
    }

    /** 3.1.0: on every PHP version (8.6 trim() does it, 8.2–8.5 did not) */
    public function testCreateTrimsAFormFeed(): void
    {
        $result = $this->manager()->createFolder('', "\fnouveau\f");

        $this->assertTrue($result->isSuccess());
        $this->assertSame('nouveau', $result->get('folder'));
    }

    /** 3.1.0: on every PHP version */
    public function testRenameTrimsAFormFeed(): void
    {
        $result = $this->manager()->renameFolder('empty', "\fvide\f");

        $this->assertTrue($result->isSuccess());
        $this->assertDirectoryExists($this->rootPath('vide'));
    }

    public function testCreateUnderAFileFails(): void
    {
        $result = $this->manager()->createFolder('logo.png', 'inside');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_OPERATION_FAILED', $result->key);
        $this->assertArrayHasKey('%error%', $result->params);
        $this->assertFileExists($this->rootPath('logo.png'));
    }

    // -- rename ---------------------------------------------------------------

    public function testRenameUsesTheSubmittedName(): void
    {
        $result = $this->manager()->renameFolder('photos', 'images');

        $this->assertTrue($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_SUCCESS_DIRRENAME', $result->key);
        $this->assertSame('images', $result->get('folder'));
        $this->assertDirectoryExists($this->rootPath('images/sub'));
        $this->assertDirectoryDoesNotExist($this->rootPath('photos'));
    }

    public function testRenameKeepsTheParent(): void
    {
        $result = $this->manager()->renameFolder('photos/sub', 'deeper');

        $this->assertTrue($result->isSuccess());
        $this->assertSame('photos/deeper', $result->get('folder'));
        $this->assertFileExists($this->rootPath('photos/deeper/deep.jpg'));
    }

    public function testRenameDecodesTheWireFormat(): void
    {
        $result = $this->manager()->renameFolder('photos', 'mes%20images');

        $this->assertTrue($result->isSuccess());
        $this->assertDirectoryExists($this->rootPath('mes images'));
    }

    public function testRenameTheRootFails(): void
    {
        $result = $this->manager()->renameFolder('', 'whatever');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_ROOT_CANNOT_BE_CHANGED', $result->key);
    }

    public function testRenameASystemFolderFails(): void
    {
        $result = $this->manager()->renameFolder('pages', 'whatever');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_ROOT_FOLDERS_CANNOT_BE_CHANGED', $result->key);
        $this->assertDirectoryExists($this->rootPath('pages'));
    }

    public function testSystemFolderListDrivesTheGuard(): void
    {
        // 'photos' is not a system folder here, 'pages' no longer is
        $manager = $this->manager(['systemFolders' => ['photos']]);

        $this->assertFalse($manager->renameFolder('photos', 'x')->isSuccess());
        $this->assertTrue($manager->renameFolder('pages', 'x')->isSuccess());
    }

    public function testTheSystemFolderGuardIgnoresCase(): void
    {
        // the config spells it one way, the disk (or the request) another
        $manager = $this->manager(['systemFolders' => ['Pages']]);

        $result = $manager->renameFolder('pages', 'x');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_ROOT_FOLDERS_CANNOT_BE_CHANGED', $result->key);
        $this->assertDirectoryExists($this->rootPath('pages'));
    }

    public function testRenameWithoutANameFails(): void
    {
        $result = $this->manager()->renameFolder('photos', '');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_ENTER_FOLDER_NEW_NAME', $result->key);
    }

    public function testRenameToTheSameNameFails(): void
    {
        $result = $this->manager()->renameFolder('photos', 'photos');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_FOLDER_NAME_UNCHANGED', $result->key);
    }

    public function testRenameOntoAnExistingFolderFails(): void
    {
        $result = $this->manager()->renameFolder('photos', 'empty');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_DESTINATION_FOLDER_ALREADY_EXISTS', $result->key);
    }

    public function testRenameOfAMissingFolderFails(): void
    {
        $result = $this->manager()->renameFolder('nope', 'whatever');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_SOURCE_FOLDER_INVALID', $result->key);
    }

    public static function slashedNameProvider(): array
    {
        return [
            'forward slash' => ['empty/moved'],
            'backslash' => ['empty\moved'],
            'wire separator' => ['empty[-]moved'],
            'leading slash' => ['/moved'],
        ];
    }

    #[DataProvider('slashedNameProvider')]
    public function testRenameRefusesANameHoldingASeparator(string $newName): void
    {
        // a rename is not a move : a separator in the name must not relocate the folder
        $result = $this->manager()->renameFolder('photos', $newName);

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_INVALID_PATH', $result->key);
        $this->assertDirectoryExists($this->rootPath('photos'));
        $this->assertDirectoryDoesNotExist($this->rootPath('empty/moved'));
        $this->assertDirectoryDoesNotExist($this->rootPath('moved'));
    }

    public function testRenameRefusesANewNameThatEscapes(): void
    {
        $result = $this->manager()->renameFolder('photos', '..[-]..[-]evil');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_INVALID_PATH', $result->key);
        $this->assertDirectoryExists($this->rootPath('photos'));
    }

    // -- move -----------------------------------------------------------------

    public function testMoveUsesTheSubmittedDestination(): void
    {
        $result = $this->manager()->moveFolder('photos', 'empty');

        $this->assertTrue($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_SUCCESS_DIRMOVE', $result->key);
        $this->assertSame('empty/photos', $result->get('folder'));
        $this->assertFileExists($this->rootPath('empty/photos/a.jpg'));
        $this->assertDirectoryDoesNotExist($this->rootPath('photos'));
    }

    public function testMoveDecodesTheWireFormat(): void
    {
        $this->manager()->createFolder('empty', 'deep');

        $result = $this->manager()->moveFolder('photos', 'empty[-]deep');

        $this->assertTrue($result->isSuccess());
        $this->assertSame('empty/deep/photos', $result->get('folder'));
        $this->assertFileExists($this->rootPath('empty/deep/photos/a.jpg'));
    }

    public function testMoveBackToTheRoot(): void
    {
        $result = $this->manager()->moveFolder('photos/sub', '');

        $this->assertTrue($result->isSuccess());
        $this->assertSame('sub', $result->get('folder'));
        $this->assertFileExists($this->rootPath('sub/deep.jpg'));
    }

    public function testMoveIntoItselfFails(): void
    {
        $result = $this->manager()->moveFolder('photos', 'photos');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_CANNOT_MOVE_INTO_ITSELF', $result->key);
        $this->assertDirectoryExists($this->rootPath('photos'));
    }

    public function testMoveIntoItsOwnChildFails(): void
    {
        $result = $this->manager()->moveFolder('photos', 'photos/sub');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_CANNOT_MOVE_INTO_ITSELF', $result->key);
        $this->assertFileExists($this->rootPath('photos/sub/deep.jpg'));
    }

    public function testMoveWhereItAlreadyIsFails(): void
    {
        $result = $this->manager()->moveFolder('photos/sub', 'photos');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_SAME_FILEPATH', $result->key);
    }

    public function testMoveIntoAMissingFolderFails(): void
    {
        $result = $this->manager()->moveFolder('photos', 'nope');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_DESTINATION_FOLDER_NOT_FOUND', $result->key);
    }

    public function testMoveOntoAnExistingFolderFails(): void
    {
        $this->manager()->createFolder('empty', 'photos');

        $result = $this->manager()->moveFolder('photos', 'empty');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_DESTINATION_FOLDER_ALREADY_EXISTS', $result->key);
    }

    public function testMoveOfAMissingFolderFails(): void
    {
        $result = $this->manager()->moveFolder('nope', 'empty');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_SOURCE_FOLDER_NOT_FOUND', $result->key);
    }

    public function testMoveASystemFolderFails(): void
    {
        $result = $this->manager()->moveFolder('pages', 'empty');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_ROOT_FOLDERS_CANNOT_BE_CHANGED', $result->key);
    }

    public function testMoveRefusesToEscape(): void
    {
        $result = $this->manager()->moveFolder('photos', '..');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_INVALID_PATH', $result->key);
        $this->assertDirectoryExists($this->rootPath('photos'));
    }

    // -- delete ---------------------------------------------------------------

    public function testDeleteAnEmptyFolder(): void
    {
        $result = $this->manager()->deleteFolder('empty');

        $this->assertTrue($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_SUCCESS_DIRDELETE', $result->key);
        $this->assertSame('', $result->get('parent'));
        $this->assertDirectoryDoesNotExist($this->rootPath('empty'));
    }

    public function testDeleteReportsTheParent(): void
    {
        $this->manager()->createFolder('photos/sub', 'gone');

        $result = $this->manager()->deleteFolder('photos/sub/gone');

        $this->assertTrue($result->isSuccess());
        $this->assertSame('photos/sub', $result->get('parent'));
    }

    public function testDeleteANonEmptyFolderFails(): void
    {
        $result = $this->manager()->deleteFolder('photos');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_FOLDER_NOT_EMPTY', $result->key);
        $this->assertDirectoryExists($this->rootPath('photos'));
    }

    public function testDeleteTheRootFails(): void
    {
        $result = $this->manager()->deleteFolder('');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_ROOT_CANNOT_BE_CHANGED', $result->key);
        $this->assertDirectoryExists($this->rootPath());
    }

    public function testDeleteASystemFolderFails(): void
    {
        $result = $this->manager()->deleteFolder('pages');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_ROOT_FOLDERS_CANNOT_BE_CHANGED', $result->key);
    }

    public function testDeleteAMissingFolderFails(): void
    {
        $result = $this->manager()->deleteFolder('nope');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('MEDIAMANAGER_ERROR_SOURCE_FOLDER_NOT_FOUND', $result->key);
    }

    public function testDeleteRefusesToEscape(): void
    {
        $result = $this->manager()->deleteFolder('../protect');

        $this->assertFalse($result->isSuccess());
        $this->assertDirectoryExists($this->protectPath(''));
    }
}
