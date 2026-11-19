<?php

declare(strict_types=1);

namespace parallelogram\nav\web\assets\editor;

use craft\web\AssetBundle;
use craft\web\assets\cp\CpAsset;
use Override;

/**
 * The tree editor's script and styles. The script is an ES module that
 * imports the ParallelogramJS drag engine from `dist/vendor`, a copy of
 * `@parallelogram-js/core/draggable` made by `npm run vendor`.
 *
 * @internal
 */
final class EditorAsset extends AssetBundle
{
    #[Override]
    public function init(): void
    {
        $this->sourcePath = __DIR__ . '/dist';
        $this->depends    = [CpAsset::class];
        $this->js         = ['editor.js'];
        $this->jsOptions  = ['type' => 'module'];
        $this->css        = ['vendor/parallelogram-js/styles/components/draggable.css', 'editor.css'];

        parent::init();
    }
}
