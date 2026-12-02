@php

	#region USE

	use Illuminate\Support\Arr;

	#endregion

@endphp

<x-narsil::ui.collapsible.collapsible-root
	:open="true"
	{{ $attributes->twMerge('group col-span-full rounded border') }}
>
	<x-narsil::ui.collapsible.collapsible-trigger
		:disabled="!Arr::get($fieldset, 'collapsible', $fieldset->collapsible ?? false)"
		class="bg-muted text-muted-foreground flex w-full items-center justify-between px-4 py-2 text-left"
	>
		<x-narsil::ui.heading.heading-root
			level="h2"
			variant="h6"
		>
			{{ Arr::get($fieldset, 'label', $fieldset->label ?? '') }}
		</x-narsil::ui.heading.heading-root>
		@if (Arr::get($fieldset, 'collapsible', $fieldset->collapsible ?? false))
			<x-narsil::ui.icon.icon-root
				class="duration-300 group-data-[state=open]:rotate-180"
				name="fa-regular-chevron-down"
			/>
		@endif
	</x-narsil::ui.collapsible.collapsible-trigger>
	<x-narsil::ui.collapsible.collapsible-panel
		class="grid grid-cols-12 gap-x-4 gap-y-8 p-4"
	>
		@foreach ($elements as $child)
			@if ($child['fieldset'])
				<x-narsil-cms::blocks.input.input-builder-fieldset
					:fieldset="$child['element']"
					:id="$child['id']"
					:languages="$languages"
					:value="$child['value']"
				/>
			@else
				<x-narsil::ui.form.form-element
					:element="$child['element']"
					:id="$child['id']"
					:languages="$languages"
					:value="$child['value']"
				/>
			@endif
		@endforeach
	</x-narsil::ui.collapsible.collapsible-panel>
</x-narsil::ui.collapsible.collapsible-root>
