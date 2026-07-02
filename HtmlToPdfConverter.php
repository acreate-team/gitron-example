<?php


namespace crm\helpers;

use kartik\mpdf\Pdf;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Yii;
use yii\helpers\Url;

class HtmlToPdfConverter
{
    public $options;

    public function getOptions()
    {
        $defaultConfig = (new ConfigVariables())->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];
        $defaultFontConfig = (new FontVariables())->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];

        return [
            'mode' => Pdf::MODE_UTF8,
            'format' => Pdf::FORMAT_A4,
            'orientation' => Pdf::ORIENT_LANDSCAPE,
            'destination' => Pdf::DEST_BROWSER,
            'cssFile' => '@webroot/crm/templates/main.css',
            'options' => [
                'defaultheaderline' => 0,
                'defaulfooterline' => 0,
                'margin_left' => 10,
                'margin_right' => 10,
                'margin_top' => 10,
                'margin_bottom' => 10,
                'shrink_tables_to_fit' => 1,
                'useSubstitutions' => false,
                'simpleTables' => false,
            ],
            'methods' => [
                'SetHeader' => [''],
                'SetFooter' => [''],
            ],
        ];
    }

    public function __construct()
    {
        $this->options = $this->getOptions();
    }

    public function setDestination($destination)
    {
        $this->options['destination'] = $destination;
    }

    public function setFilename($fileName)
    {
        $this->options['filename'] = $fileName;
    }

    public function export(string $content, string $fileName = null, $withHeader = true)
    {
        $content = preg_replace('/<title>.*?<\/title>/is', '<title></title>', $content);
        
        $this->options['content'] = $content;
        if(!$withHeader){
            unset($this->options['methods']['SetHeader']);
        }
		
		try {
			$result = (new Pdf($this->options))->render();
			return $result;
		} catch (\Exception $e) {
			throw $e;
		}
    }
}