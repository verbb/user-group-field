# Usage
This plugin provides a Field Type where you can select one or more user groups. To create the field, go to Settings → Fields in your control panel.

## Field Settings
Use **Available User Groups** to choose which groups editors can select in this field. Leave **All** selected to include every group, including groups created later, or deselect **All** and choose specific groups. For example, a field used to control access to school content could offer Students, Faculty, and School Administrators while leaving out groups used only for control panel publishing.

There are three display modes:
- As a dropdown, where you can select only 1 group.
- As a group of checkboxes, where you can select 1 or more groups.
- As a group of radio buttons, where you can select only 1 group.

![A User Group field displayed as checkboxes](../../screenshots/user-group-field.png)

## Templating
To list the group(s) selected:

```twig
{% set groups = entry.userGroupFieldHandle.getGroups() %}

{% for group in groups %}
    {{ group.name }}
{% endfor %}
```

To get only the first group:

```twig
{% set group = entry.userGroupFieldHandle.getGroups() | first %}

{% if group %}
    {{ group.name }}
{% endif %}
```

To get only the UIDs of the selected groups, without loading the groups themselves:

```twig
{% set groupUids = entry.userGroupFieldHandle.getGroupIds() %}
```

To check if the current user is in any of the groups selected:

```twig
{% if entry.userGroupFieldHandle.inGroup(currentUser) %}
    <h1>User can access</h1>
{% endif %}
```

To check if the current user can access something based on the group selection:

```twig
{% if entry.userGroupFieldHandle.canAccess(currentUser) %}
    <h1>User can access</h1>
{% endif %}
```

_Note: This check is always true for admins._

You can also query a User Group Field using the `uid` of a user group.

```twig
{% set userGroup = craft.app.userGroups.getGroupByHandle('myUserGroup') %}

{% set entries = craft.entries.section('blog').userGroupFieldHandle(userGroup.uid).all() %}
```

## Caching
When you render this field across many entries, you can enable caching of the available user groups. The cached list is refreshed whenever a user group is saved or deleted. Pass `true` as the cache argument in Twig:

```twig
{% set groups = entry.userGroupFieldHandle.getGroups(true) %}

{% if entry.userGroupFieldHandle.inGroup(currentUser, true) %}
    <p>You belong to one of the selected groups.</p>
{% endif %}

{% if entry.userGroupFieldHandle.canAccess(currentUser, true) %}
    <p>You have access.</p>
{% endif %}
```

`inGroup()` checks membership, while `canAccess()` also grants access to administrators. Both return `false` for a guest. These conditions control the output of this template; hiding a link does not protect its destination. Apply the corresponding access check on the page that serves restricted content too.
