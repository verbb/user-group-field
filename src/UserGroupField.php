<?php
namespace verbb\usergroupfield;

use verbb\usergroupfield\base\PluginTrait;
use verbb\usergroupfield\fields\UserGroupField as UserGroupFieldField;
use verbb\usergroupfield\models\UserGroupCollection;

use Craft;
use craft\base\Plugin;
use craft\events\RegisterComponentTypesEvent;
use craft\services\Fields;
use craft\services\UserGroups;

use yii\base\Event;

class UserGroupField extends Plugin
{
    // Properties
    // =========================================================================

    public string $schemaVersion = '2.0.0';


    // Traits
    // =========================================================================

    use PluginTrait;


    // Public Methods
    // =========================================================================

    public function init(): void
    {
        parent::init();

        self::$plugin = $this;

        $this->_registerFieldTypes();
        $this->_registerEventHandlers();
    }


    // Private Methods
    // =========================================================================

    private function _registerFieldTypes(): void
    {
        Event::on(Fields::class, Fields::EVENT_REGISTER_FIELD_TYPES, function(RegisterComponentTypesEvent $event) {
            $event->types[] = UserGroupFieldField::class;
        });
    }

    private function _registerEventHandlers(): void
    {
        $clearCache = function() {
            Craft::$app->getCache()->delete(UserGroupCollection::CACHE_KEY);
        };

        Event::on(UserGroups::class, UserGroups::EVENT_AFTER_SAVE_USER_GROUP, $clearCache);
        Event::on(UserGroups::class, UserGroups::EVENT_AFTER_DELETE_USER_GROUP, $clearCache);
    }

}
