<?php
/**
 * @link https://github.com/simialbi/yii2-schema-org
 * @copyright Copyright (c) 2017 Simon Karlen
 * @license MIT
 */

namespace simialbi\yii2\schemaorg\commands;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\ArrayHelper;
use yii\helpers\Console;
use yii\helpers\FileHelper;
use yii\helpers\Json;

/**
 * Class SchemaOrgController
 *
 * @package simialbi\yii2\schemaorg\commands
 * @author Simon Karlen <simi.albi@outlook.com>
 * @author Mehdi Achour <machour@gmail.com>
 *
 * @property \simialbi\yii2\schemaorg\Module $module
 *
 * @phpstan-type SchemaReference array{'@id': string}
 * @phpstan-type SchemaText string|array{'@value': string, '@language'?: string}
 * @phpstan-type SchemaProperty array{name: string, types: string[], description: string|null, see: string}
 * @phpstan-type SchemaClass array{properties?: SchemaProperty[], ...<string, mixed>}
 */
class ModelsController extends Controller
{
    /**
     * The schemas definition file url pattern
     */
    const DEFINITION_FILE = 'https://schema.org/version/%s/schemaorg-current-http.jsonld';

    /**
     * {@inheritdoc}
     */
    public $defaultAction = 'generate';

    /**
     * @var string[] The schemas requested by the user
     */
    public array $schemas = [];

    /**
     * @var string The namespace for generated classes and traits
     */
    public string $namespace = 'simialbi\yii2\schemaorg\models';

    /**
     * @var string The target folder for generated classes and traits
     */
    public string $folder = '@simialbi/yii2/schemaorg/models';

    /**
     * @var boolean Wether to remove old files before re-generating
     */
    public bool $removeOld = false;

    /**
     * @var string[] Classes not to generate
     */
    public array $blackList = ['Class', 'Boolean', 'Date', 'DateTime', 'Float', 'Number', 'Text', 'Time'];

    /**
     * Generates the user-requested schemas along with all required traits
     *
     * @param string $version The Schema.org version to use when generating files
     * @return int The exit code
     * @throws \yii\base\Exception
     * @throws \Exception
     */
    public function actionGenerate(string $version = 'latest'): int
    {
        if (empty($this->namespace)) {
            $this->stderr('You must specify a namespace for the generated files using --namespace', Console::FG_RED);
            $this->stderr("\n");
            return ExitCode::CONFIG;
        }

        if (empty($this->folder)) {
            $this->stderr('You must specify a folder for the generated files using --folder', Console::FG_RED);
            $this->stderr("\n");
            return ExitCode::CONFIG;
        }

        if ($this->schemas) {
            $this->stdout('Generating schema.org models "');
            $this->stdout(implode(',', $this->schemas), Console::FG_YELLOW, Console::BOLD);
            $this->stdout('" from version: ');
        } else {
            $this->stdout('Generating ');
            $this->stdout('all', Console::FG_YELLOW, Console::BOLD);
            $this->stdout(' schema.org models from version: ');
        }
        $this->stdout($version, Console::FG_GREEN, Console::ITALIC);
        $this->stdout("\n");

        $this->namespace = Yii::getAlias($this->namespace);
        $this->folder = Yii::getAlias($this->folder);

        $this->stdout("Creating directories \n");
        FileHelper::createDirectory($this->folder, 0777, true);
        FileHelper::createDirectory(Yii::getAlias('@runtime/cache'), 0777);

        if ($this->removeOld) {
            /** @var string[] $files */
            $files = FileHelper::findFiles($this->folder, ['except' => ['Model.php']]);
            $this->stdout('Clearing old files: found ' . count($files), Console::FG_YELLOW);
            $this->stdout("\n");
            foreach ($files as $file) {
                FileHelper::unlink($file);
            }
        }

        $file = Yii::getAlias("@runtime/cache/schemas-$version.json");
        if (!file_exists($file) || $version === 'latest') {
            $url = sprintf(self::DEFINITION_FILE, $version);
            copy($url, $file);
        }

        /** @var array<string, mixed> $json */
        // @phpstan-ignore argument.type (an unreadable file fails in Json::decode())
        $json = Json::decode(file_get_contents($file));
        /* Old version
        $schemas = ArrayHelper::remove($json, '@graph', []);

        $data = [];
        foreach ($schemas as $schema) {
//            $id = ArrayHelper::remove($schema, '@id');
            $graphs = ArrayHelper::remove($schema, '@graph');
            foreach ($graphs as $k => $graph) {
                if (!isset($graph['@type'])) {
                    unset($graphs[$k]);
                    continue;
                }
                if (is_array($graph['@type'])) {
                    $graphs[$k]['@type'] = implode(',', $graph['@type']);
                }
            }
            $data = ArrayHelper::merge($data, ArrayHelper::index($graphs, null, ['@type']));
        }
        /*/ // @since 3.5
        /** @var array<int, array{'@id': string, '@type'?: string|string[]}> $graphs */
        $graphs = ArrayHelper::remove($json, '@graph', []);

        $data = [];
        foreach ($graphs as $k => $graph) {
            if (!isset($graph['@type'])) {
                unset($graphs[$k]);
                continue;
            }
            if (is_array($graph['@type'])) {
                $graphs[$k]['@type'] = implode(',', $graph['@type']);
            }
        }
        $data = ArrayHelper::merge($data, ArrayHelper::index($graphs, null, ['@type']));
        //*/

        /** @var array<int, array<string, mixed>> $properties */
        $properties = ArrayHelper::remove($data, 'rdf:Property');
        /** @var array<int, SchemaClass> $classNodes */
        $classNodes = ArrayHelper::remove($data, 'rdfs:Class');
        /** @var array<string, SchemaClass> $classes */
        $classes = ArrayHelper::index($classNodes, '@id');

        foreach ($properties as $property) {
            /** @var SchemaText $label */
            $label = ArrayHelper::remove($property, 'rdfs:label', '');
            if (is_array($label) && isset($label['@value'])) {
                $label = $label['@value'];
            }
            if (empty($label)) {
                continue;
            }
            /** @var SchemaReference|SchemaReference[] $classUsages */
            $classUsages = ArrayHelper::remove($property, 'schema:domainIncludes', []);
            /** @var SchemaReference|SchemaReference[]|null $rangeIncludes */
            $rangeIncludes = ArrayHelper::remove($property, 'schema:rangeIncludes');
            /** @var SchemaText $comment */
            $comment = ArrayHelper::remove($property, 'rdfs:comment', '');
            if (is_array($comment) && isset($comment['@value'])) {
                $comment = $comment['@value'];
            }
            /** @var string $id */
            $id = ArrayHelper::remove($property, '@id');
            $see = str_replace('schema:', 'https://schema.org/', $id);
            if ($rangeIncludes === null) {
                continue;
            }
            if (ArrayHelper::isAssociative($rangeIncludes)) {
                $rangeIncludes = [$rangeIncludes];
            }
            foreach ($classUsages as $className) {
                if (is_array($className)) {
                    /** @var string $className */
                    $className = ArrayHelper::remove($className, '@id', $className);
                }
                /** @var SchemaProperty[] $classProperties */
                $classProperties = ArrayHelper::getValue($classes, [$className, 'properties'], []);
                ArrayHelper::setValue($classes, [$className, 'properties'], array_merge(
                    $classProperties,
                    [
                        [
                            'name' => $label,
                            'types' => array_flip(array_flip(array_map(
                                [$this, 'mapType'],
                                ArrayHelper::getColumn(
                                    $rangeIncludes,
                                    '@id'
                                )
                            ))),
                            'description' => preg_replace('#<br ?/?>#i', '', $comment),
                            'see' => $see
                        ]
                    ]
                ));
            }
        }

        /** @var array<string, SchemaClass> $classes */
        $this->traverseClasses($classes);

        if (!empty($this->schemas)) {
            foreach ($classes as $key => $class) {
                unset($classes[$key]);
                $key = str_replace('schema:', '', $key);
                $classes[$key] = $class;
            }
            $classes = ArrayHelper::filter($classes, $this->schemas);
        }

        $this->stdout("\n");
        /** @var SchemaClass $class */
        foreach ($classes as $class) {
            /** @var SchemaText $label */
            $label = ArrayHelper::remove($class, 'rdfs:label', '');
            if (is_array($label) && isset($label['@value'])) {
                $label = $label['@value'];
            }
            if (empty($label) || false !== in_array($label, $this->blackList)) {
                continue;
            }
            // e.g. https://schema.org/3DModel generates as className "3DModel" what's not allowed in PHP
            $className = (preg_match('#^(\d|Class$)#', $label)) ? 'Model' . $label : $label;

            $this->stdout('*** creating class ');
            $this->stdout($this->namespace . '\\' . $className, Console::FG_YELLOW, Console::BOLD);
            $this->stdout("\n");

            /** @var SchemaText $comment */
            $comment = ArrayHelper::getValue($class, 'rdfs:comment', '');
            if (is_array($comment) && isset($comment['@value'])) {
                $comment = $comment['@value'];
            }

            // Add array type to properties that may be arrays
            /** @var SchemaProperty[] $classProperties */
            $classProperties = ArrayHelper::getValue($class, 'properties', []);
            $class['properties'] = ArrayHelper::index($classProperties, 'name');
            foreach ($class['properties'] as $k => $property) {
                foreach ($property['types'] as $type) {
                    if (ctype_upper($type[0])) {
                        $class['properties'][$k]['types'][] = 'array';
                        $class['properties'][$k]['types'][] = 'Model';
                        continue 2;
                    }
                }
            }

            $contents = $this->renderPartial('class', [
                'namespace' => $this->namespace,
                'description' => preg_replace(
                    '#<br ?/?>#i',
                    '',
                    $comment
                ),
                'className' => $className,
                'label' => $label,
                'properties' => $class['properties']
            ]);
            if (false !== file_put_contents($this->folder . '/' . $className . '.php', $contents)) {
                $this->stdout("*** class {$this->namespace}\\$className created", Console::FG_GREEN);
                $this->stdout("\n\n");
            } else {
                $this->stderr("*** failed to create {$this->namespace}\\$className", Console::FG_RED);
                $this->stderr("\n\n");
            }
        }

        return ExitCode::OK;
    }

    /**
     * {@inheritdoc}
     */
    public function options($actionID): array
    {
        $options = parent::options($actionID);

        if ($actionID === 'generate') {
            $options[] = 'schemas';
            $options[] = 'namespace';
            $options[] = 'folder';
            $options[] = 'removeOld';
            $options[] = 'blackList';
        }

        return $options;
    }

    /**
     * Get data type
     * @param string $type
     * @return string
     */
    private function mapType(string $type): string
    {
        $type = str_replace('schema:', '', $type);

        return match ($type) {
            'URL', 'Text', 'Date', 'DateTime', 'Time' => 'string',
            'Number' => 'float',
            'Integer' => 'int',
            'Class' => 'ModelClass',
            'Boolean', 'True', 'False' => 'bool',
            default => $type
        };
    }

    /**
     * Traverse all classes and inherit properties from parents
     *
     * @param array<array-key, SchemaClass|null> $classes
     * @param array<array-key, SchemaClass|null>|null $allClasses
     * @throws \Exception
     */
    private function traverseClasses(array &$classes, ?array $allClasses = null): void
    {
        if ($allClasses === null) {
            $allClasses = $classes;
        }

        foreach ($classes as &$class) {
            /** @var SchemaReference|SchemaReference[] $parentClasses */
            // @phpstan-ignore argument.type (null if the parent class is not in the definition file)
            $parentClasses = ArrayHelper::remove($class, 'rdfs:subClassOf', []);
            if (ArrayHelper::isAssociative($parentClasses)) {
                $parentClasses = [$parentClasses];
            }

            /** @var SchemaReference $parentClass */
            foreach ($parentClasses as $k => $parentClass) {
                $parentClasses[$k] = ArrayHelper::getValue($allClasses, $parentClass['@id']);
                if ($parentClass === null) {
                    continue;
                }
            }

            /** @var array<int, SchemaClass|null> $parentClasses */
            $this->traverseClasses($parentClasses, $allClasses);

            foreach ($parentClasses as $parentClass) {
                /** @var SchemaClass $class */
                ArrayHelper::setValue($class, 'properties', ArrayHelper::merge(
                    ArrayHelper::getValue($class, 'properties', []),
                    // @phpstan-ignore argument.type (null if the parent class is not in the definition file)
                    ArrayHelper::getValue($parentClass, 'properties', [])
                ));
            }
        }
    }
}
