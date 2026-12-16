<x-pagina-publica titulo="Este enlace ya no está disponible">
    <p>El enlace del comprobante venció o está incompleto. Para proteger tus datos, los enlaces duran {{ config('app.dias_enlace_comprobante') }} días.</p>
    <p>Si necesitas ver el comprobante, pide un enlace nuevo a la empresa que hizo la entrega.</p>
    <p class="muted"><a href="{{ route('privacidad') }}">Aviso de privacidad</a></p>
</x-pagina-publica>
