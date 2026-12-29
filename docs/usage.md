## Introduction

This MODX Extra adds a custom manager page that allows you to create and
maintain a list of crosslinks. Each entry of the crosslinks list take the form
of `text => resource` where `text` is the searched linktext and `resource` is
the linked resource. A plugin replaces each linktext on a MODX resource with a
crosslink.

## Manager page

The manager page is opened with the menu entry `Extras > Crosslinks`. A link is
created with the button `Add Link` and can be updated, duplicated and removed
with the icons in the grid or with a right click.

| Field     | Description                                                                                                                                    |
|-----------|------------------------------------------------------------------------------------------------------------------------------------------------|
| Text      | The linktext. It can contain letters, numbers, spaces and the characters `:.;,-_`. Each linktext can only be used once.                        |
| Resource  | The linked resource.                                                                                                                           |
| Parameter | Optional keys and values, that are added to the URL of the link.                                                                                |

The linktext is case sensitive. A resource does not get a link to itself, and
there is no link to a missing, deleted or unpublished resource. The resource cache is cleared,
when a link is created, updated or removed.

The settings tab is only available for users with the permission `settings` or
`crosslinks_settings`.

## Plugin

The crosslink plugin parses the content field on render and replaces all
occurrences of each linktext with the markup defined in the tpl chunk. This can
be used to set a link to the crosslinked resource for a given linktext. The
plugin replaces the linktext only in the content field of the resource.

No links are created inside MODX tags, HTML tags, HTML comments, the tags
`script`, `style` and `textarea` and the tags listed in the setting
`crosslinks.disabledTags`. If more than one linktext matches at the same
position, the longest linktext is used.

!!! warning "Nested tags"

    A tag listed in `crosslinks.disabledTags` is only protected up to its first
    closing tag. Avoid tags that can be nested inside themselves, such as `div`,
    `span` or `ul`. In `<div><div>…</div> linktext</div>` the linktext is still
    replaced, although it is inside the outer `div`.

Crosslinks uses the following system settings in the namespace `crosslinks`:

| Key                         | Name                 | Description                                                                                                                                                                                                                              | Default                  |
|-----------------------------|----------------------|------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|--------------------------|
| crosslinks.debug            | Debug                | Log debug information in the MODX error log.                                                                                                                                                                                             | No                       |
| crosslinks.disabledTags     | Disabled Tags        | Comma-separated list of HTML tags Crosslinks does not replace text inside.                                                                                                                                                               | a,form,select            |
| crosslinks.enabledContexts  | Enabled Contexts     | Comma-separated list of context keys Crosslinks works in only.                                                                                                                                                                           | -                        |
| crosslinks.enabledTemplates | Enabled Templates    | Comma-separated list of template IDs Crosslinks works in only.                                                                                                                                                                           | -                        |
| crosslinks.fullwords        | Only Full Words      | Replace only full words of a Crosslinks link in the resource content.                                                                                                                                                                    | Yes                      |
| crosslinks.limit            | Limit Replacements   | Limit the maximum replacements of one crosslink text in one resource to this number (0 = No Limit).                                                                                                                                      | 0                        |
| crosslinks.sections         | Restrict to Sections | Replace Crosslinks links only in sections marked with `<!-- CrosslinksStart -->` and `<!-- CrosslinksEnd -->`. The section markers can be changed with the settings `crosslinks.sectionsStart` and `crosslinks.sectionsEnd`.             | No                       |
| crosslinks.sectionsEnd      | Section End Marker   | Marker at the end of a section processed by Crosslinks. The restriction to marked sections can be activated in the setting `crosslinks.sections`.                                                                                        | `<!-- CrosslinksEnd -->` |
| crosslinks.sectionsStart    | Section Start Marker | Marker at the start of a section processed by Crosslinks. The restriction to marked sections can be activated in the setting `crosslinks.sections`.                                                                                      | `<!-- CrosslinksStart -->` |
| crosslinks.tpl              | Link Template        | Template Chunk for the link replacement.                                                                                                                                                                                                 | Crosslinks.linkTpl       |

## Available placeholders

The following placeholders are available in the linkTpl chunk used by the plugin:

| Placeholder | Description                           |
|-------------|---------------------------------------|
| text        | The linktext being referenced.        |
| link        | The link to the resource              |
| resource    | The id of the linked resource         |
| parameter   | JSON encoded link parameters          |

The default chunk for these placeholders is available with the `Crosslinks.`
prefix. If you want to change the chunk, you have to duplicate it, change the
duplicate and reference the duplicate in the MODX system settings. The default
chunk would be reset with each update of the Crosslinks extra.
