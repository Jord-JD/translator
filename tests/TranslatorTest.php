<?php

namespace Tests;

use JordJD\Translator\Exceptions\TranslationDataFileNotFoundException;
use JordJD\Translator\Exceptions\UnableToLoadTranslationDataException;
use JordJD\Translator\Translator;
use PHPUnit\Framework\TestCase;

class TranslatorTest extends TestCase
{
    public function testTranslationsPreserveFalseyValuesAndNullFallsBack()
    {
        $translator = new Translator();
        $translator->loadTranslationArray([
            'empty' => '',
            'zero' => 0,
            'false' => false,
            'null' => null,
        ]);

        $this->assertSame('', $translator->translate('empty'));
        $this->assertSame(0, $translator->translate('zero'));
        $this->assertFalse($translator->translate('false'));
        $this->assertSame('null', $translator->translate('null'));
        $this->assertSame('missing', $translator->translate('missing'));
    }

    public function testPlaceholdersAndInspectionApis()
    {
        $translator = new Translator();
        $translator->loadTranslationArray(['welcome' => 'Welcome, :name!']);

        $this->assertSame('Welcome, Jordan!', $translator->translate('welcome', [':name' => 'Jordan']));
        $this->assertTrue($translator->has('welcome'));
        $this->assertSame(['welcome' => 'Welcome, :name!'], $translator->all());
    }

    public function testJsonFilesCanBeLoadedAndInvalidFilesFailClearly()
    {
        $valid = tempnam(sys_get_temp_dir(), 'translator-');
        file_put_contents($valid, '{"hello":"Hello"}');

        $translator = new Translator();
        $translator->loadTranslationData($valid);
        $this->assertSame('Hello', $translator->translate('hello'));

        file_put_contents($valid, '{invalid');
        try {
            $translator->loadTranslationData($valid);
            $this->fail('Invalid JSON should throw an exception.');
        } catch (UnableToLoadTranslationDataException $exception) {
            $this->assertSame($valid, $exception->getMessage());
        } finally {
            unlink($valid);
        }
    }

    public function testMissingFilesFailClearly()
    {
        $this->expectException(TranslationDataFileNotFoundException::class);

        (new Translator())->loadTranslationData(sys_get_temp_dir().'/missing-translator-file.json');
    }
}
