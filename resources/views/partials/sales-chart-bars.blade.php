@php
  $chartItems = $chart['items'] ?? [];
  $chartMax = $chart['max'] ?? 0;
  $colCount = count($chartItems);
  $gridStyle = $colCount > 0 ? "grid-template-columns: repeat({$colCount}, minmax(0, 1fr));" : '';
@endphp

<div class="relative pt-8 pb-2">
  <!-- Garis bantu horizontal halus -->
  <div class="pointer-events-none absolute inset-x-0 top-8 bottom-8 flex flex-col justify-between">
    <div class="border-b border-white/[0.04]"></div>
    <div class="border-b border-white/[0.04]"></div>
    <div class="border-b border-white/[0.04]"></div>
    <div class="border-b border-white/10"></div>
  </div>

  <div @if(!empty($containerId)) id="{{ $containerId }}" @endif
       style="{{ $gridStyle }}"
       class="relative z-10 grid gap-2 sm:gap-4 items-end h-56">
    @foreach($chartItems as $bar)
      @php
        $isPeak = $chartMax > 0 && $bar['total'] === $chartMax;
        $heightPct = $chartMax > 0 && $bar['total'] > 0 ? max(16, (int) round(($bar['total'] / $chartMax) * 100)) : 8;
      @endphp
      <div class="group relative flex flex-col items-center h-full justify-end">
        <!-- Tooltip Hover -->
        <div class="pointer-events-none print:hidden opacity-0 group-hover:opacity-100 transition-opacity duration-200 absolute -top-2 -translate-y-full left-1/2 -translate-x-1/2 z-20 whitespace-nowrap bg-[#0A0E17] border border-[#C9A227]/50 rounded-sm px-2.5 py-1.5 shadow-lg text-center">
          <span class="block text-[10px] text-[#A0AAB9]">{{ $bar['full_label'] }}</span>
          <span class="block text-xs font-bold text-[#C9A227] tabular-nums">Rp {{ number_format($bar['total'], 0, ',', '.') }}</span>
          <span class="block text-[10px] text-white/80 tabular-nums">{{ $bar['count'] }} transaksi</span>
        </div>

        <!-- Batang Grafik -->
        <div class="w-full max-w-[40px] flex-1 flex items-end justify-center pb-2.5">
          <div style="height: {{ $heightPct }}%;"
               class="w-full rounded-t-md transition-all duration-500 {{ $isPeak ? 'bg-gradient-to-t from-[#C9A227] to-[#ECC953] shadow-[0_0_24px_rgba(201,162,39,0.28)]' : ($bar['total'] > 0 ? 'bg-[#2B3447] group-hover:bg-[#3A4660]' : 'bg-[#1C2333] group-hover:bg-[#2A3348]') }}">
          </div>
        </div>

        <!-- Label -->
        <span class="text-[11px] font-medium truncate max-w-full {{ $isPeak ? 'text-[#ECC953] font-semibold' : 'text-[#9AA3B2] group-hover:text-white' }} transition-colors">
          {{ $bar['label'] }}
        </span>
      </div>
    @endforeach
  </div>
</div>
