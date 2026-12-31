<?php
namespace verbb\usergroupfield\fields;

use verbb\usergroupfield\models\UserGroupCollection;

use Craft;
use craft\base\ElementInterface;
use craft\base\Field;
use craft\base\PreviewableFieldInterface;
use craft\db\QueryParam;
use craft\elements\db\ElementQueryInterface;
use craft\helpers\ArrayHelper;
use craft\helpers\Db;
use craft\helpers\ElementHelper;
use craft\helpers\Html;
use craft\helpers\Json;
use craft\helpers\StringHelper;
use craft\models\UserGroup;

use yii\db\Schema;

class UserGroupField extends Field implements PreviewableFieldInterface
{
    // Constants
    // =========================================================================

    public const MODE_DROPDOWN = 'dropdown';
    public const MODE_CHECKBOXES = 'checkboxes';
    public const MODE_RADIO = 'radio';


    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('user-group-field', 'User Group');
    }

    public static function icon(): string
    {
        return '@verbb/usergroupfield/icon-mask.svg';
    }

    public static function dbType(): string
    {
        return Schema::TYPE_TEXT;
    }

    public static function queryCondition(array $instances, mixed $value, array &$params): ?array
    {
        $field = reset($instances);

        if ($field->mode === self::MODE_CHECKBOXES) {
            $param = QueryParam::parse($value);

            if (empty($param->values)) {
                return null;
            }

            if ($param->operator === QueryParam::NOT) {
                $param->operator = QueryParam::OR;
                $negate = true;
            } else {
                $negate = false;
            }

            $condition = [$param->operator];
            $qb = Craft::$app->getDb()->getQueryBuilder();
            $valueSql = static::valueSql($instances);

            foreach ($param->values as $value) {
                $condition[] = $qb->jsonContains($valueSql, $value);
            }

            return $negate ? ['not', $condition] : $condition;
        }

        $param = QueryParam::parse($value);
        $uids = array_filter($param->values, fn(mixed $val) => is_string($val) && StringHelper::isUUID($val));

        // Anything other than a group UID is compared with the stored text as-is
        if (!$uids || isset($param->values['value'])) {
            return parent::queryCondition($instances, $value, $params);
        }

        // The other modes also store an array of UIDs, but content saved by older versions can be a plain UID, which
        // isn't valid JSON. Check the text for either, rather than using a JSON condition that fails for a plain UID.
        $negate = $param->operator === QueryParam::NOT;
        $condition = [$negate ? QueryParam::AND : $param->operator];
        $valueSql = static::valueSql($instances);

        foreach ($param->values as $key => $val) {
            $valCondition = Db::parseParam($valueSql, [$negate ? QueryParam::NOT : QueryParam::OR, $val], columnType: Schema::TYPE_JSON);

            if (isset($uids[$key])) {
                $inArray = ['like', $valueSql, '"' . $val . '"'];

                $valCondition = $negate
                    ? ['and', $valCondition, ['or', [$valueSql => null], ['not', $inArray]]]
                    : ['or', $valCondition, $inArray];
            }

            $condition[] = $valCondition;
        }

        return $condition;
    }


    // Properties
    // =========================================================================

    public string $mode = self::MODE_DROPDOWN;
    public array $userGroups = [];
    public array|string $availableGroups = '*';


    // Public Methods
    // =========================================================================

    public function normalizeValue(mixed $value, ?ElementInterface $element = null): mixed
    {
        if (is_string($value) && !empty($value)) {
            $value = Json::decodeIfJson($value);

            if (is_string($value)) {
                $value = [$value];
            }
        }

        if (is_a($value, UserGroupCollection::class)) {
            return $value;
        }

        return new UserGroupCollection([
            'groupIds' => $value,
        ]);
    }

    public function serializeValue(mixed $value, ?ElementInterface $element = null): mixed
    {
        $value = $value->getGroupIds();

        return parent::serializeValue($value, $element);
    }

    public function getSettingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate('user-group-field/_field/settings', [
            'field' => $this,
            'userGroups' => $this->_getUserGroupOptions(),
            'modes' => [
                self::MODE_DROPDOWN => Craft::t('user-group-field', 'Dropdown'),
                self::MODE_CHECKBOXES => Craft::t('user-group-field', 'Checkboxes'),
                self::MODE_RADIO => Craft::t('user-group-field', 'Radio buttons'),
            ],
        ]);
    }

    public function getPreviewHtml(mixed $value, ElementInterface $element): string
    {
        $labels = [];

        if ($value && $groups = $value->getGroups()) {
            foreach ($groups as $group) {
                $labels[] = Html::encode(Craft::t('site', $group->name));
            }
        }

        return implode(', ', $labels);
    }


    // Protected Methods
    // =========================================================================

    protected function inputHtml(mixed $value, ?ElementInterface $element, bool $inline): string
    {
        $id = Html::id($this->handle);
        $namespacedId = Craft::$app->getView()->namespaceInputId($id);

        $userGroups = $this->_getUserGroupOptions();

        if ($this->availableGroups !== '*') {
            $userGroups = array_values(array_filter($userGroups, fn(array $option) => in_array($option['value'], (array)$this->availableGroups, true)));
        }

        return Craft::$app->getView()->renderTemplate('user-group-field/_field/input', [
            'name' => $this->handle,
            'value' => $value,
            'field' => $this,
            'id' => $id,
            'namespacedId' => $namespacedId,
            'userGroups' => $userGroups,
            'mode' => $this->mode,
        ]);
    }


    // Private Methods
    // =========================================================================

    private function _getUserGroupOptions(): array
    {
        // Group UIDs keep field settings portable between environments.
        return array_map(function(UserGroup $userGroup) {
            return [
                'label' => $userGroup->name,
                'value' => $userGroup->uid,
            ];
        }, Craft::$app->getUserGroups()->getAllGroups());
    }
}
