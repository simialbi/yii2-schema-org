<?php

/** @var \yii\web\View $this */
/** @var string $description */
/** @var string $className */
/** @var string $label */
/** @var array<string, array{name: string, types: string[], description: string, see: string}> $properties */
/** @var string $namespace */

echo '<?php' . "\n";
?>

namespace <?= $namespace ?>;

use simialbi\yii2\schemaorg\models\Model;

/**
<?php foreach (explode("\n", $description) as $chunk): ?>
 * <?= wordwrap($chunk, 75, "\n * ") . "\n" ?>
<?php endforeach; ?>
 *
 * @see https://schema.org/<?= $label . "\n" ?>
 */
class <?= $className; ?> extends Model
{
<?php foreach ($properties as $property): ?>
    /**
<?php foreach (explode("\n", $property['description']) as $chunk): ?>
     * <?= wordwrap($chunk, 75, "\n     * ") . "\n"; ?>
<?php endforeach; ?>
     *
     * @var <?= implode('|', $property['types']) . "\n"; ?>
     * @see <?= $property['see'] . "\n"; ?>
     */
    public <?= implode('|', $property['types']); ?> $<?= $property['name'] ?>;

<?php endforeach; ?>
}
