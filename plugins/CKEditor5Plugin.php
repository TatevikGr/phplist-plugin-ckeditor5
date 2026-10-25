<?php

class CKEditor5Plugin extends phplistPlugin
{
    const VERSION_FILE = 'version.txt';
    const CODE_DIR = '/CKEditor5Plugin/';
    const DEFAULT_TOOLBAR = 'sourceEditing, undo, redo, findAndReplace, selectAll, |, heading, style, |, '
        . 'fontSize, fontFamily, fontColor, fontBackgroundColor, |, '
        . 'bold, italic, underline, strikethrough, subscript, superscript, code, removeFormat, |, '
        . 'bulletedList, numberedList, todoList, outdent, indent, alignment, |, '
        . 'link, bookmark, insertImage, insertTable, insertTableLayout, mediaEmbed, horizontalLine, pageBreak, '
        . 'specialCharacters, |, highlight, blockQuote, htmlEmbed, textPartLanguage, showBlocks, fullscreen';

    /*
     *  Inherited variables
     */
    public $name = 'CKEditor5 plugin';
    public $editorProvider = true;
    public $authors = 'Tatevik Grigoryan';
    public $description = 'Provides the CKEditor5 for editing messages and templates.';
    public $documentationUrl = 'https://resources.phplist.com/plugin/ckeditor5';
    public $enabled = 1;
    private $pluginPath;

    public function __construct()
    {
        $this->coderoot = dirname(__FILE__) . '/' . __CLASS__ . '/';
        $this->version = (is_file($f = $this->coderoot . self::VERSION_FILE))
            ? file_get_contents($f)
            : '';
        $this->pluginPath = substr(PLUGIN_ROOTDIR, 0, 1) == '/' ? PLUGIN_ROOTDIR : $GLOBALS['pageroot'] . '/admin/' . PLUGIN_ROOTDIR;
        $elPath = $this->pluginPath . self::CODE_DIR . 'elFinder';

        $this->settings = array(
            'ckeditor5_license_key' => array(
                'value' => 'GPL',
                'description' => 'Licence key from ckeditor.js',
                'type' => 'text',
                'allowempty' => 0,
                'category' => 'CKEditor5',
            ),
            'ckeditor5_width' => [
                'value' => 600,
                'description' => 'Width in px of elFinder Area',
                'type' => 'integer',
                'allowempty' => 0,
                'min' => 100,
                'max' => 800,
                'category' => 'CKEditor5',
            ],
            'ckeditor5_height' => [
                'value' => 600,
                'description' => 'Min height in px of CKeditor Area',
                'type' => 'integer',
                'allowempty' => 0,
                'min' => 100,
                'max' => 800,
                'category' => 'CKEditor5',
            ],
            'ckeditor5_toolbar' => array(
                'value' => self::DEFAULT_TOOLBAR,
                'description' => 'Toolbar items, comma separated. Use | for a separator and - for a line break. '
                    . 'An unknown item name makes the editor fall back to the default toolbar.',
                'type' => 'textarea',
                'allowempty' => 0,
                'category' => 'CKEditor5',
            ),
            'ckeditor5_elfinder_path' => array(
                'value' => $elPath,
                'description' => 'path to elFinder',
                'type' => 'text',
                'allowempty' => 0,
                'category' => 'CKEditor5',
            ),
            'elfinder_image_directory' => array(
                'value' => getConfig('kcfinder_image_directory') ?? 'image',
                'description' => 'Name of the image subdirectory of the file upload directory',
                'type' => 'text',
                'allowempty' => 0,
                'category' => 'CKEditor5',
            ),
            'elfinder_files_directory' => array(
                'value' => getConfig('kcfinder_files_directory') ?? 'files',
                'description' => 'Name of the files subdirectory of the file upload directory',
                'type' => 'text',
                'allowempty' => 0,
                'category' => 'CKEditor5',
            ),
            'elfinder_thumbnail_directory' => array(
                'value' => '.tmb',
                'description' => 'Name of the thumbnail subdirectory inside the image upload directory',
                'type' => 'text',
                'allowempty' => 0,
                'category' => 'CKEditor5',
            ),
        );

        parent::__construct();
    }

    public function editor($fieldName, $content): string
    {
        $width = getConfig('ckeditor5_width') ?? 900;
        $height = getConfig('ckeditor5_height') ?? 450;
        $licenseKey = getConfig('ckeditor5_license_key');
        $licenseKeyScript = "licenseKey: '$licenseKey'";
        $editorUrl = $this->pluginPath . self::CODE_DIR . 'ckeditor5/ckeditor5.umd.js';
        $cssUrl = $this->pluginPath . self::CODE_DIR . 'ckeditor5/ckeditor5-editor.css';
        $contentCss = $this->pluginPath . self::CODE_DIR . 'ckeditor5/ckeditor5-content.css';

        $htmlSupport = "htmlSupport: {
            disallow: [
                { name: 'script' },
                { name: /.*/, attributes: /^on.*/ },
                { name: 'iframe' }
            ],
            allow: [
                {
                    name: /.*/,
                    attributes: true,
                    classes: true,
                    styles: true
                }
            ],
        }";

        $script = $this->editorScript($fieldName, $width, $height, $licenseKeyScript, $htmlSupport, $this->parseToolbar((string) getConfig('ckeditor5_toolbar')));
        $fieldName = htmlspecialchars($fieldName);
        $content = htmlspecialchars($content);

        return $this->textArea($fieldName, $content, $cssUrl, $contentCss) . $this->scriptForSyncLoad($editorUrl, $script);
    }

    private function parseToolbar(string $list): array
    {
        $items = array_map('trim', preg_split('/[,\r\n]+/', $list));

        return array_values(array_filter($items, function ($item) {
            return preg_match('/^([A-Za-z][A-Za-z0-9:]*|\||-)$/', $item) === 1;
        }));
    }

    private function scriptForSyncLoad(string $editorUrl, $ckScript): string
    {
        return <<<END
<script type="text/javascript" src="$editorUrl"></script>
<script>
$ckScript
</script>
END;
    }

    private function textArea(string $fieldName, string $content, string $cssUrl, string $contentCss): string
    {
        return "
		<link rel='stylesheet' href=" . $cssUrl . " crossorigin>
		<link rel='stylesheet' href=" . $contentCss . " crossorigin>
<textarea id=\"$fieldName\" name=\"$fieldName\">$content</textarea>";
    }

    private function editorScript(string $fieldName, $width, $height, $licenseKeyScript, $htmlSupport, array $toolbarItems): string
    {
        $toolbarJson = json_encode($toolbarItems ?: $this->parseToolbar(self::DEFAULT_TOOLBAR));
        $defaultToolbarJson = json_encode($this->parseToolbar(self::DEFAULT_TOOLBAR));
        $pluginUrl = './?pi=CKEditor5Plugin&page=serve_elfinder';
        $script = <<<END
function MinHeightPlugin(editor) {
  this.editor = editor;
}
const { ClassicEditor,Essentials,Alignment,AutoLink,Autosave,BlockQuote,Bold,Code,FontBackgroundColor,FontColor,FontFamily,
	FontSize,GeneralHtmlSupport,Heading,Highlight,HorizontalLine,HtmlComment,HtmlEmbed,Indent,IndentBlock,Italic,Link,
	Paragraph,PlainTableOutput,RemoveFormat,Strikethrough,Subscript,Superscript,Table,TableCaption,TableCellProperties,
	TableColumnResize,TableLayout,TableProperties,TableToolbar,Underline, SourceEditing,MediaEmbed,PictureEditing,
	AutoImage,ImageBlock,TextTransformation,TodoList,ImageCaption,ImageInsert,ImageInsertViaUrl,ImageResize,ImageStyle,
	ImageTextAlternative,ImageToolbar,ImageUpload, LinkImage, ImageInsertUI,ImageInline,List,ListProperties,
	FindAndReplace,SelectAll,SpecialCharacters,SpecialCharactersEssentials,PasteFromOffice,ShowBlocks,Style,PageBreak,
	Fullscreen,TextPartLanguage,Bookmark} = CKEDITOR;

MinHeightPlugin.prototype.init = function() {
  this.editor.ui.view.editable.extendTemplate({
    attributes: {
      style: {
        minHeight: '{$height}px'
      }
    }
  });
};

// Pre-filters the HTML loaded into the editor (initial data and setData):
// - <script> elements are removed together with their content (the model would otherwise keep the code as text)
// - tables with header cells are marked as content tables; bare tables, as written by CKEditor 4, are otherwise
//   loaded as layout tables, which cannot hold header cells
function LegacyHtmlFilterPlugin(editor) {
  this.editor = editor;
}
LegacyHtmlFilterPlugin.prototype.init = function() {
  const processor = this.editor.data.processor;
  const toView = processor.toView.bind(processor);
  processor.toView = function(html) {
    if (!/<(script|th|thead)[\\s>]/i.test(html)) {
      return toView(html);
    }
    const doc = new DOMParser().parseFromString(html, 'text/html');
    doc.querySelectorAll('script').forEach(function (el) { el.remove(); });
    doc.querySelectorAll('table').forEach(function (table) {
      if (table.querySelector('th, thead') && !table.closest('figure.table')) {
        table.classList.add('content-table');
      }
    });
    return toView(doc.head.innerHTML + doc.body.innerHTML);
  };
};

const toolbarItems = $toolbarJson;
const defaultToolbarItems = $defaultToolbarJson;

function editorConfig(items) {
    return {
        plugins: [ MinHeightPlugin,LegacyHtmlFilterPlugin,Essentials,Alignment,AutoLink,AutoImage,Autosave,BlockQuote,Bold,Code,
            FontBackgroundColor,FontColor,FontFamily,FontSize,GeneralHtmlSupport,Heading,Highlight,HorizontalLine,
            HtmlComment,HtmlEmbed,ImageBlock,ImageCaption,ImageInline,ImageInsert,ImageInsertUI,ImageInsertViaUrl,
            ImageStyle,ImageTextAlternative,ImageToolbar,ImageUpload,Indent,IndentBlock,Italic,Link,LinkImage,List,
            ListProperties,MediaEmbed,Paragraph,PictureEditing,PlainTableOutput,RemoveFormat,SourceEditing,
            Strikethrough,Subscript,Superscript,Table,TableCaption,TableCellProperties,TableColumnResize,TableLayout,
            TableProperties,TableToolbar,TextTransformation,TodoList,Underline,
            FindAndReplace,SelectAll,SpecialCharacters,SpecialCharactersEssentials,PasteFromOffice,ShowBlocks,Style,
            PageBreak,Fullscreen,TextPartLanguage,Bookmark
        ],
        $licenseKeyScript,
        $htmlSupport,
        image: {
            toolbar: ['toggleImageCaption', 'imageTextAlternative', '|', 'imageStyle:inline', 'imageStyle:wrapText', 'imageStyle:breakText']
        },
        table: {
            contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells', 'tableProperties', 'tableCellProperties']
        },
        toolbar: {
            items: items,
            shouldNotGroupWhenFull: true
        },
        fontFamily: { supportAllValues: true },
        fontSize: {
            options: [10, 12, 14, 'default', 18, 20, 22],
            supportAllValues: true
        },
        heading: {
            options: [
                { model: 'paragraph', title: 'Paragraph', class: 'ck-heading_paragraph' },
                { model: 'heading1', view: 'h1', title: 'Heading 1', class: 'ck-heading_heading1' },
                { model: 'heading2', view: 'h2', title: 'Heading 2', class: 'ck-heading_heading2' },
                { model: 'heading3', view: 'h3', title: 'Heading 3', class: 'ck-heading_heading3' },
                { model: 'heading4', view: 'h4', title: 'Heading 4', class: 'ck-heading_heading4' },
                { model: 'heading5', view: 'h5', title: 'Heading 5', class: 'ck-heading_heading5' },
                { model: 'heading6', view: 'h6', title: 'Heading 6', class: 'ck-heading_heading6' }
            ]
        },
        style: {
            definitions: [
                { name: 'Article category', element: 'h3', classes: [ 'category' ] },
                { name: 'Info box', element: 'p', classes: [ 'info-box' ] },
                { name: 'Side quote', element: 'blockquote', classes: [ 'side-quote' ] },
                { name: 'Marker', element: 'span', classes: [ 'marker' ] },
                { name: 'Spoiler', element: 'span', classes: [ 'spoiler' ] }
            ]
        },
        language: {
            textPartLanguage: [
                { title: 'Arabic', languageCode: 'ar' },
                { title: 'English', languageCode: 'en' },
                { title: 'French', languageCode: 'fr' },
                { title: 'German', languageCode: 'de' },
                { title: 'Hebrew', languageCode: 'he' },
                { title: 'Spanish', languageCode: 'es' }
            ]
        }
    };
}

document.addEventListener("DOMContentLoaded", function () {
    const element = document.querySelector('textarea#$fieldName');

    // an unknown item name in the configured toolbar makes creation fail, so retry with the default toolbar
    ClassicEditor.create(element, editorConfig(toolbarItems))
        .catch(error => {
            console.error('CKEditor5 initialization failed, using the default toolbar:', error);

            return ClassicEditor.create(element, editorConfig(defaultToolbarItems));
        })
        .then(editor => {
            editor.ui.view.toolbar.element.addEventListener("click", (event) => {
                if (event.target.accept && event.target.accept.includes("image")) {
                    openElFinder(editor, 'image');
                }
            });

            function openElFinder(editor, fileType) {
                const fileManager = window.open(
                    '$pluginUrl',
                    'File Manager',
                    'width=$width,height=$height'
                );

                fileManager.addEventListener('message', function handleFile(event) {
                    if (event.origin !== window.location.origin) return;

                    const data = event.data;
                    const imageExtensions = [ 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'bmp' ];

                    if (data.mceAction === 'fileSelected') {
                        const fileUrl = new URL(data.data.url, window.location.origin).href;

                        if (imageExtensions.includes(data.data.url.split('.').pop().toLowerCase())) {
                            editor.model.change(writer => {
                                const imageElement = writer.createElement('imageBlock', {
                                    src: fileUrl,
                                    alt: data.data.name
                                });
                                editor.model.insertContent(imageElement, editor.model.document.selection);
                            });
                        } else {
                            editor.model.change(writer => {
                                const linkText = data.data.name || fileUrl;
                                const textNode = writer.createText(linkText, { linkHref: fileUrl });
                                editor.model.insertContent(textNode, editor.model.document.selection);
                            });
                        }

                        fileManager.close();
                        window.removeEventListener('message', handleFile);
                    }
                });
            }
        })
        .catch(error => {
            console.error('CKEditor5 initialization failed:', error);
        });
});

END;
        return $script;
    }

    public function adminMenu(): array
    {
        return array(
            "ckeditor5_settings" => "Ckedotor5 Settings",
        );
    }

    public function display($action)
    {
        if ($action == "ckeditor5_settings") {
            echo '<h1>Ckedotor5 Configuration</h1>';
            echo '<p>Configure your Ckedotor5 integration here.</p>';
        }
    }

    public function getCkeditorVersion($url) {
        preg_match('/ckeditor5\/([\d\.]+)\//', $url, $matches);
        return $matches[1] ?? null;
    }

    public function dependencyCheck(): array
    {
        global $editorplugin;

        return array(
            'No other editor enabled' => empty($editorplugin) || $editorplugin == __CLASS__,
            'phpList version 3.5.5 or later' => version_compare(VERSION, '3.5.5-RC1') >= 0,
        );
    }
}
