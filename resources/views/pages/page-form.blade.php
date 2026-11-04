@extends('narsil::layouts.auth')

@section('body')
	<x-narsil::blocks.resource-form
		:form-data="$data"
		:form="$form"
	>
		@if ($form->model)
			<x-slot:toolbar>
				<x-narsil::blocks.tooltip.tooltip-root
					:tooltip="trans('narsil-cms::live-editor.title')"
				>
					<x-narsil::ui.button.button-root
						:as-child="true"
						:href="$liveEditorUrl"
						aria-label="{{ trans('narsil-cms::live-editor.title') }}"
						size="icon"
						variant="outline"
					>
						<x-narsil::ui.icon.icon-root
							name="fa-regular-pen-to-square"
						/>
					</x-narsil::ui.button.button-root>
				</x-narsil::blocks.tooltip.tooltip-root>
				@if ($previewUrl)
					<x-narsil::blocks.tooltip.tooltip-root
						:tooltip="trans('narsil-cms::live-editor.preview.title')"
					>
						<x-narsil::ui.button.button-root
							:as-child="true"
							:href="$previewUrl"
							aria-label="{{ trans('narsil-cms::live-editor.preview.title') }}"
							rel="noopener noreferrer"
							size="icon"
							target="_blank"
							variant="outline"
						>
							<x-narsil::ui.icon.icon-root
								name="fa-regular-eye"
							/>
						</x-narsil::ui.button.button-root>
					</x-narsil::blocks.tooltip.tooltip-root>
				@endif
				@if ($revisions)
					<x-narsil::blocks.tooltip.tooltip-root
						:tooltip="trans('narsil::ui.revisions')"
					>
						<x-narsil::ui.button.button-root
							aria-label="{{ trans('narsil::ui.revisions') }}"
							size="icon"
							variant="outline"
							x-on:click="$dispatch('page-revisions-open')"
						>
							<x-narsil::ui.icon.icon-root
								name="fa-regular-clock-rotate-left"
							/>
						</x-narsil::ui.button.button-root>
					</x-narsil::blocks.tooltip.tooltip-root>
				@endif
			</x-slot:toolbar>
		@endif
	</x-narsil::blocks.resource-form>
	@if ($revisions)
		<div
			x-data="{ dialogOpen: false }"
			x-on:page-revisions-open.window="dialogOpen = true"
		>
			<x-narsil::ui.dialog.dialog-portal>
				<div
					x-on:dialog-close.stop="dialogOpen = false"
				>
					<x-narsil::ui.dialog.dialog-backdrop />
					<x-narsil::ui.dialog.dialog-popup
						aria-labelledby="page-revision-history-title"
						class="max-w-3xl"
						variant="right"
						x-trap.inert.noscroll="dialogOpen"
					>
						<x-narsil::ui.dialog.dialog-header
							class="border-b pr-12"
						>
							<x-narsil::ui.dialog.dialog-title
								id="page-revision-history-title"
							>
								{{ trans('narsil::ui.revisions') }}
							</x-narsil::ui.dialog.dialog-title>
						</x-narsil::ui.dialog.dialog-header>
						<div
							class="min-h-0 flex-1 overflow-y-auto p-4"
						>
							<x-narsil::ui.table.table-wrapper>
								<x-narsil::ui.table.table-root>
									<x-narsil::ui.table.table-header>
										<x-narsil::ui.table.table-row>
											@foreach ($revisionColumns as $label)
												<x-narsil::ui.table.table-head>
													{{ $label }}
												</x-narsil::ui.table.table-head>
											@endforeach
											<x-narsil::ui.table.table-head />
										</x-narsil::ui.table.table-row>
									</x-narsil::ui.table.table-header>
									<x-narsil::ui.table.table-body>
										@foreach ($revisions as $revision)
											<x-narsil::ui.table.table-row>
												<x-narsil::ui.table.table-cell>
													<span
														class="inline-flex items-center gap-2"
													>
														{{ $revision['number'] }}
														@if ($revision['published'])
															<x-narsil::ui.icon.icon-root
																aria-label="{{ trans('narsil-cms::revisions.published') }}"
																class="text-constructive size-4"
																name="fa-regular-eye"
															/>
														@endif
													</span>
												</x-narsil::ui.table.table-cell>
												<x-narsil::ui.table.table-cell>
													{{ $revision['createdAt'] }}
												</x-narsil::ui.table.table-cell>
												<x-narsil::ui.table.table-cell>
													{{ $revision['creator'] }}
												</x-narsil::ui.table.table-cell>
												<x-narsil::ui.table.table-cell>
													<x-narsil::blocks.tooltip.tooltip-root
														:tooltip="$revision['label']"
													>
														<x-narsil::ui.button.button-root
															:form="$revision['formId']"
															aria-label="{{ $revision['label'] }}"
															size="icon-sm"
															type="submit"
															variant="ghost"
														>
															<x-narsil::ui.icon.icon-root
																name="fa-regular-clock-rotate-left"
															/>
														</x-narsil::ui.button.button-root>
													</x-narsil::blocks.tooltip.tooltip-root>
												</x-narsil::ui.table.table-cell>
											</x-narsil::ui.table.table-row>
										@endforeach
									</x-narsil::ui.table.table-body>
								</x-narsil::ui.table.table-root>
							</x-narsil::ui.table.table-wrapper>
						</div>
					</x-narsil::ui.dialog.dialog-popup>
				</div>
			</x-narsil::ui.dialog.dialog-portal>
		</div>
	@endif
	@foreach ($revisions as $revision)
		<form
			action="{{ $restoreUrl }}"
			id="{{ $revision['formId'] }}"
			method="POST"
		>
			@csrf
			<input
				name="revision"
				type="hidden"
				value="{{ $revision['uuid'] }}"
			>
		</form>
	@endforeach
@endsection
