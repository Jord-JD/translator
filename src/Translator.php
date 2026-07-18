<?php

namespace JordJD\Translator;

use JordJD\Translator\Exceptions\TranslationDataFileNotFoundException;
use JordJD\Translator\Exceptions\UnableToLoadTranslationDataException;

class Translator
{
    private $data = [];

    /**
     * Translator constructor.
     * @param string $language
     * @throws TranslationDataFileNotFoundException
     * @throws UnableToLoadTranslationDataException
     */
    public function __construct(string $language = null)
    {
        if (!$language) {
            return;
        }

        $file = $this->getDefaultLanguageDirectory().basename($language).'.json';

        if (file_exists($file)) {
            $this->loadTranslationData($file);
        }
    }

    /**
     * @return string
     */
    public function getDefaultLanguageDirectory()
    {
        return __DIR__.'/../../../../resources/lang/';
    }

    /**
     * @param string $file
     * @throws TranslationDataFileNotFoundException
     * @throws UnableToLoadTranslationDataException
     */
    public function loadTranslationData(string $file)
    {
        if (!file_exists($file)) {
            throw new TranslationDataFileNotFoundException($file);
        }

        $data = json_decode(file_get_contents($file), true);

        if ($data === null) {
            throw new UnableToLoadTranslationDataException($file);
        }

        $this->loadTranslationArray($data);
    }

    /**
     * Merge translation data supplied by the application.
     *
     * @param array $data
     */
    public function loadTranslationArray(array $data)
    {
        $this->data = array_merge($this->data, $data);
    }

    /**
     * Determine whether a translation key has been loaded.
     *
     * @param string $string
     *
     * @return bool
     */
    public function has($string)
    {
        return array_key_exists($string, $this->data);
    }

    /**
     * Return all loaded translation data.
     *
     * @return array
     */
    public function all()
    {
        return $this->data;
    }

    /**
     * @param string $string
     * @param array  $replace
     *
     * @return mixed
     */
    public function translate($string, array $replace = [])
    {
        if (!$this->has($string) || $this->data[$string] === null) {
            return $string;
        }

        $translated = $this->data[$string];

        if (!$replace || !is_string($translated)) {
            return $translated;
        }

        $placeholders = [];
        foreach ($replace as $key => $value) {
            $placeholders[':'.ltrim($key, ':')] = $value;
        }

        return strtr($translated, $placeholders);
    }
}
