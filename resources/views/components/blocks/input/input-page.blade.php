<x-narsil::blocks.combobox.combobox-root
	:id="$id"
	:fetch-params="$fetchParams"
	:min-search-length="3"
	:multiple="$multiple"
	:name="$name"
	:options="$options"
	:required="$required"
	:value="$value"
	{{ $attributes->twMerge() }}
	fetch-route="site-pages.search"
	value-path="identifier"
	x-on:combobox-change="translationValues[fieldLanguage] = $event.detail.value"
	x-on:field-language-change.window="value = translationValues[$event.detail.value] ?? ''"
	x-on:form-language-change.window="value = translationValues[$event.detail.value] ?? ''"
/>
