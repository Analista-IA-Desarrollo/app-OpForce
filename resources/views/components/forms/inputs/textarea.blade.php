@php
    $size = $size ?? $options['size'] ?? '20x3';
    [$cols, $rows] = explode('x', $size);
@endphp

{{ html()->textarea($name, old($name))
    ->id($name)
    ->class('form-control ' . (isset($class) ? $class : ''))
    ->cols($cols)
    ->rows($rows)
    ->attribute('style', 'resize: vertical')
    ->attributes((isset($options) ? $options : []))
}}

@if (strpos($class, 'ckeditor') !== false)
    @once
        @include('nucleo.ui.lib.ckeditor')
    @endonce
@endif