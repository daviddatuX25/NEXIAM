<script>
	import { cn } from "@/lib/utils.js";

	let {
		ref = $bindable(null),
		class: className,
		variant = 'default',
		children,
		...restProps
	} = $props();
</script>

<div
	bind:this={ref}
	data-slot="card"
	class={cn(
		"text-card-foreground flex flex-col gap-5 py-5 rounded-[var(--radius,0.5rem)] transition-[box-shadow,transform,border-color] duration-200",
		variant === 'glass'
			? 'glass-panel border-border shadow-sm'
			: variant === 'craft'
				? 'craft-card-depth'
				: variant === 'solid'
					? 'border border-border bg-card-solid shadow-sm'
					: 'border border-border bg-card-solid shadow-sm hover:border-input',
		className
	)}
	{...restProps}
>
	{@render children?.()}
</div>
