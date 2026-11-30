{{--
    Diff per bidang + foto berdampingan (07 §8.2). `$fields` dan `$media`
    dikirim lewat ViewEntry::viewData() di ReviewRevision.
--}}
<div class="fi-revision-diff space-y-6">
    @if (empty($fields) && empty($media))
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Tidak ada perbedaan yang terdeteksi antara isi revisi dan versi terbit saat ini.
        </p>
    @endif

    @if (! empty($fields))
        <table class="fi-ta-table w-full text-sm">
            <thead>
                <tr class="text-left text-gray-500 dark:text-gray-400">
                    <th class="py-2 pr-4 font-medium">Bidang</th>
                    <th class="py-2 pr-4 font-medium">Sebelum</th>
                    <th class="py-2 font-medium">Sesudah</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($fields as $row)
                    <tr class="border-t border-gray-100 align-top dark:border-white/10">
                        <td class="py-2 pr-4 font-medium">{{ $row['field'] }}</td>
                        <td class="py-2 pr-4 whitespace-pre-wrap text-gray-500 dark:text-gray-400">{{ $row['before'] }}</td>
                        <td class="py-2 whitespace-pre-wrap">{{ $row['after'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if (! empty($media))
        <div class="space-y-4">
            @foreach ($media as $collection => $pair)
                <div>
                    <p class="mb-2 text-sm font-medium">{{ $collection }}</p>
                    <div class="flex flex-wrap gap-4">
                        <div>
                            <p class="mb-1 text-xs text-gray-500 dark:text-gray-400">Sebelum</p>
                            <div class="flex gap-2">
                                @forelse ($pair['before'] as $url)
                                    <img src="{{ $url }}" alt="" class="h-20 w-20 rounded-lg object-cover" />
                                @empty
                                    <span class="text-xs text-gray-400">—</span>
                                @endforelse
                            </div>
                        </div>
                        <div>
                            <p class="mb-1 text-xs text-gray-500 dark:text-gray-400">Sesudah</p>
                            <div class="flex gap-2">
                                @forelse ($pair['after'] as $url)
                                    <img src="{{ $url }}" alt="" class="h-20 w-20 rounded-lg object-cover" />
                                @empty
                                    <span class="text-xs text-gray-400">—</span>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
