{{-- Mantenimiento · estilos y utilidades del módulo, incrustados (sin compilar) --}}
@push('head')
	<meta name="csrf-token" content="{{ csrf_token() }}">
	<style>{!! file_get_contents(app_path('Modulos/Mantenimiento/Frontend/Estilos/mantenimiento.css')) !!}</style>
@endpush
@push('scripts')
	<script>{!! file_get_contents(app_path('Modulos/Mantenimiento/Frontend/Scripts/mantenimiento.js')) !!}</script>
@endpush
