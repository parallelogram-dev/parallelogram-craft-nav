<?php

declare(strict_types=1);

namespace parallelogram\nav\web\assets\editor;

use craft\web\AssetBundle;
use craft\web\assets\cp\CpAsset;
use Override;
use parallelogram\craftkit\craft\cp\UiKitAsset;

/**
 * The tree editor's script and styles. The script is an ES module that imports the ParallelogramJS
 * drag engine as `@parallelogram-js/core/draggable.js`, which craft-kit's CP UI kit ships and adds
 * to Craft's import map.
 *
 * @internal
 */
final class EditorAsset extends AssetBundle
{
    #[Override]
    public function init(): void
    {
        $this->sourcePath = __DIR__ . '/dist';
        $this->depends    = [CpAsset::class, UiKitAsset::class];
        $this->js         = ['editor.js'];
        $this->jsOptions  = ['type' => 'module'];
        $this->css        = ['editor.css'];

        parent::init();
    }
}
