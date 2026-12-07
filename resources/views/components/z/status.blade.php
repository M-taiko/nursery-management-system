@props(['value'])

@php
    // Domain status → [tag tone, icon]. Label comes from the statuses catalogue.
    $map = [
        // billing
        'paid' => ['good', 'pi-check-circle'],
        'pending' => ['warn', 'pi-clock'],
        'partial' => ['info', 'pi-wallet'],
        'overdue' => ['bad', 'pi-exclamation-triangle'],
        'cancelled' => ['bad', 'pi-times-circle'],
        'draft' => ['warn', 'pi-file-edit'],
        'approved' => ['good', 'pi-check-circle'],
        'rejected' => ['bad', 'pi-times-circle'],
        // attendance & people
        'present' => ['good', 'pi-check-circle'],
        'absent' => ['bad', 'pi-times-circle'],
        'late' => ['warn', 'pi-clock'],
        'excused' => ['info', 'pi-info-circle'],
        'holiday' => ['info', 'pi-calendar'],
        'active' => ['good', 'pi-check-circle'],
        'inactive' => ['neutral', 'pi-minus-circle'],
        'graduated' => ['info', 'pi-flag'],
        'withdrawn' => ['neutral', 'pi-minus-circle'],
        'paused' => ['warn', 'pi-pause'],
        'expired' => ['neutral', 'pi-clock'],
        // trips
        'scheduled' => ['warn', 'pi-clock'],
        'in_progress' => ['info', 'pi-sync'],
        'completed' => ['good', 'pi-check-circle'],
        'waiting' => ['warn', 'pi-clock'],
        'picked' => ['info', 'pi-truck'],
        'dropped' => ['good', 'pi-home'],
        // incidents
        'minor' => ['info', 'pi-info-circle'],
        'moderate' => ['warn', 'pi-exclamation-triangle'],
        'severe' => ['bad', 'pi-exclamation-circle'],
        // evaluation levels
        'excellent' => ['good', 'pi-star'],
        'very_good' => ['good', 'pi-star'],
        'average' => ['warn', 'pi-minus-circle'],
        'needs_improvement' => ['bad', 'pi-exclamation-circle'],
    ];

    [$tone, $icon] = $map[$value] ?? ['neutral', 'pi-tag'];
@endphp

<span {{ $attributes->class(['z-tag', 'z-tag-' . $tone]) }}><i class="pi {{ $icon }}"></i>{{ label($value) }}</span>
