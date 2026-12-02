# Builder

CMS owns the builder input, components, signed-template markup, and translations. Builder fields select reusable blocks for dynamic page content. PIM uses fixed attribute groups instead.

Custom relation inputs can implement `RelationInput` to resolve public values without introducing package dependencies in CMS. `InputData::validationRules()` and `settingsRules()` let plugins validate content and field settings through the field registry.

## Content components

`Narsil::contentComponent($handle, $component)` registers a content renderer supplied by an optional package. `contentComponents()` exposes the mapping to a host renderer. Packages own their components and markup; the host can dispatch them through Blade's dynamic-component support without referencing any particular extension.
