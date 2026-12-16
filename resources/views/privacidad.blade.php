<x-pagina-publica titulo="Aviso de privacidad">
    <p class="muted">Última actualización: 15 de diciembre de 2026</p>
    <p>rutapyme es un prototipo académico que ayuda a las pymes a organizar sus entregas. Aquí explicamos qué datos personales se usan y para qué.</p>

    <h2>¿Quién es responsable de tus datos?</h2>
    <p>La empresa que te vende y despacha el pedido. Su nombre aparece en el comprobante y en los correos que recibes. rutapyme es la herramienta que usa para gestionar la entrega.</p>

    <h2>¿Qué datos se usan?</h2>
    <ul>
        <li><strong>Clientes:</strong> nombre, teléfono, correo, dirección, ubicación en el mapa, datos del pedido y notas para la entrega.</li>
        <li><strong>Quien recibe el pedido:</strong> nombre y, si el repartidor la toma, una foto de la entrega.</li>
        <li><strong>Administradores y repartidores:</strong> nombre, correo, teléfono, contraseña protegida y registro de las acciones que realizan.</li>
    </ul>

    <h2>¿Para qué se usan?</h2>
    <p>Para planificar la ruta, entregar el pedido, avisarte, emitir el comprobante y resolver reclamos. No se usan para publicidad ni se venden.</p>

    <h2>¿Quién puede verlos?</h2>
    <ul>
        <li>Los administradores de la empresa que despacha y el repartidor asignado.</li>
        <li>Cualquier persona que tenga el enlace del comprobante, mientras esté vigente. Compártelo solo con quien corresponda.</li>
    </ul>

    <h2>¿Qué servicios externos participan?</h2>
    <ul>
        <li><strong>Supabase y Laravel Cloud:</strong> base de datos y alojamiento de la aplicación.</li>
        <li><strong>Nominatim:</strong> recibe la dirección para ubicarla en el mapa.</li>
        <li><strong>Servicio de rutas OSRM:</strong> recibe las coordenadas para calcular el recorrido.</li>
        <li><strong>OpenStreetMap:</strong> entrega las imágenes del mapa a administradores y repartidores.</li>
        <li><strong>Correo y WhatsApp:</strong> se usan para enviarte el aviso o el comprobante.</li>
    </ul>
    <p>A Nominatim y OSRM no se envían tu nombre, teléfono ni correo. Algunos de estos servicios pueden procesar datos fuera de Chile.</p>

    <h2>¿Cuánto tiempo se guardan?</h2>
    <p>El enlace del comprobante vence a los {{ config('app.dias_enlace_comprobante') }} días. Los datos del pedido se conservan en el sistema de la empresa; por ahora no se eliminan de forma automática, pero puedes pedir su eliminación.</p>

    <h2>¿Qué derechos tienes?</h2>
    <p>Puedes pedir acceso a tus datos, corregirlos, eliminarlos o bloquear su uso, según la Ley N° 19.628 sobre protección de la vida privada. Para hacerlo, contacta a la empresa que despachó tu pedido e indica el número de pedido o de comprobante.</p>

    <h2>Cookies</h2>
    <p>Solo se usan las cookies necesarias para iniciar sesión y proteger los formularios. No hay cookies de publicidad ni de seguimiento.</p>
</x-pagina-publica>
