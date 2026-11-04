@php
	use Illuminate\Support\Js;
@endphp

<div
	{{ $attributes->except('options')->twMerge('relative col-span-full flex flex-col items-center justify-center rounded px-4 py-2') }}
	data-builder-id="{{ $builderKey }}"
	data-builder-name="{{ $name }}"
	data-builder-path="{{ $id }}"
	data-builder-template-error="{{ trans('narsil-cms::errors.descriptions.builder_load_failed') }}"
	x-bind:aria-busy="templateLoading"
	x-data="narsilSortableList({
    itemsRef: 'items',
    itemSelector: ':scope > [data-builder-item]',
    templateSelector: ':scope > template[data-builder-template]',
    indexToken: {{ Js::from($indexToken) }},
    uuidToken: {{ Js::from($uuidToken) }},
    prefix: {{ Js::from($name) }},
    idPrefix: {{ Js::from($id) }},
    keepEmptyContainer: true,
})"
	x-on:narsil-builder-add.window="if ($event.detail.builderId === $el.dataset.builderId) add($event.detail.blockId, $event.detail.placeholderId)"
	x-on:sortable-list-move.window="moveById($event.detail.id, $event.detail.direction)"
	x-on:sortable-list-remove.window="removeById($event.detail.id)"
>
	<input
		name="{{ $name }}"
		type="hidden"
		value=""
	>
	<div
		class="flex w-full flex-col items-center justify-center"
		x-ref="items"
		x-sort:config="{ draggable: '[data-builder-item]' }"
		x-sort="sync()"
	>
		@foreach ($items as $index => $entry)
			<x-narsil-cms::blocks.input.input-builder-add
				:blocks="$blocks"
				:builder-id="$builderKey"
				@class(['mb-2', 'mt-2' => $index > 0])
				:connect-above="$index > 0"
				:placeholder="$entry['uuid']"
			/>
			<x-narsil-cms::blocks.input.input-builder-item
				:block="$entry['block']"
				:builder-id="$id"
				:builder-name="$name"
				:item-index="$index"
				:item-uuid="$entry['uuid']"
				:item="$entry['item']"
				:languages="$languages"
			/>
		@endforeach
		@if ($blocks !== [])
			<x-narsil-cms::blocks.input.input-builder-add
				:blocks="$blocks"
				:builder-id="$builderKey"
				@class(['not-first:mt-2' => $items !== []])
				:connect-above="$items !== []"
				:tail="true"
			/>
		@endif
	</div>
	@foreach ($templateUrls as $blockId => $templateUrl)
		<template
			data-builder-template="{{ $blockId }}"
			data-builder-template-url="{{ $templateUrl }}"
		></template>
	@endforeach
	<x-narsil::ui.field.field-error
		x-cloak
		x-show="templateError"
		x-text="templateError"
	/>
	<div
		class="absolute top-0 -z-10 size-full"
	>
		<svg
			class="bg-sidebar pointer-events-none absolute inset-0 size-full"
			data-slot="background-grid"
		>
			<defs>
				<pattern
					height="16"
					id="{{ $name }}"
					patternUnits="userSpaceOnUse"
					width="16"
				>
					<path
						class="stroke-border"
						d="M 16 0 L 0 0 0 16"
						fill="none"
						stroke-width="0.5"
					/>
				</pattern>
			</defs>
			<rect
				fill="url(#{{ $name }})"
				height="100%"
				mask="url(#fade-mask)"
				width="100%"
			/>
		</svg>
	</div>
</div>
