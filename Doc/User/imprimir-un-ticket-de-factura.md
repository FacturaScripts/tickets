Con el plugin Tickets puedes imprimir en una impresora de tickets presupuestos, pedidos, albaranes, facturas y recibos de cliente. El programa genera el ticket y la app FSPrinter, instalada en el ordenador donde está la impresora, lo recibe y lo imprime.

## ⚙️ Antes de empezar

- Tienes que haber añadido una impresora y haber conectado la app FSPrinter (se explica más abajo en **Conectar una impresora**).
- La app debe permanecer abierta mientras imprimes: si la cierras, los tickets quedan pendientes hasta que vuelvas a abrirla.

## 🖨️ Imprimir un ticket

1. Abre el documento (presupuesto, pedido, albarán o factura de cliente) y pulsa la flecha que hay junto al botón **Imprimir**.
2. Elige **Ticket**.

![Menú del botón Imprimir de una factura, con la flecha marcada con el 1 y la opción Ticket marcada con el 2](../Assets/imprimir-un-ticket-de-factura/01-menu-imprimir-ticket.png)

3. En **Formato** elige el tipo de ticket (**Normal** o **Regalo**).
4. En **Nº de copias** indica cuántas copias quieres (de 1 a 10).
5. Pulsa el botón con el nombre de tu impresora, por ejemplo **TPV - Imprimir**.

![Pantalla Imprimir ticket con el formato marcado con el 3, el número de copias con el 4 y el botón de imprimir con el 5](../Assets/imprimir-un-ticket-de-factura/02-formulario-imprimir-ticket.png)

El programa muestra el aviso **Enviando a la impresora** y te devuelve al documento. La app imprime el ticket en cuanto lo recibe.

Si tu impresora tiene cajón portamonedas, pulsa **Imprimir + abrir cajón** en lugar del botón de imprimir: además de imprimir, abre el cajón. Si pides varias copias, el cajón se abre solo con la primera.

Debajo de cada impresora aparece el **Canal websocket** (los cuatro últimos caracteres del canal por el que se comunica el programa con la app). El botón de la impresora se muestra en verde si la app ha dado señales de vida en los últimos 10 minutos. Si no, se muestra en amarillo y aparece la fecha de la **Última conexión**: puedes imprimir igualmente, pero el ticket esperará hasta que la app se conecte.

Si todavía no hay ninguna impresora, la pantalla muestra el aviso **Ninguna impresora conectada o configurada.** y, abajo, **Conectar una impresora** con el botón **Impresoras**, que te lleva al listado de impresoras.

## 🧾 Documentos y formatos

Según el documento desde el que imprimes, puedes elegir estos formatos:

- **Normal**: ticket completo, con los datos de la empresa y del documento, las líneas, los impuestos, el total y, si lo activas en la impresora, las formas de pago y los recibos. Disponible en presupuestos, pedidos, albaranes y facturas de cliente.
- **Regalo**: lista solo las líneas (cantidad y referencia o descripción), sin importes. Disponible en los mismos documentos.
- **Recibo**: imprime los datos del recibo (factura, cliente, número, fecha, importe y fecha de pago o de vencimiento). Disponible en los recibos de cliente.

Otros plugins pueden añadir sus propios formatos. Por ejemplo, el plugin Servicios añade el formato **Servicio** para imprimir los servicios.

## 🔌 Conectar una impresora

### Añadir la impresora

1. Ve al **menú Administrador** y elige **Tickets**.

![Menú Administrador desplegado, con Administrador marcado con el 1 y Tickets marcado con el 2](../Assets/imprimir-un-ticket-de-factura/03-menu-administrador-tickets.png)

3. Pulsa **Nuevo**.

![Botón Nuevo del listado de impresoras marcado con el 3](../Assets/imprimir-un-ticket-de-factura/04-boton-nueva-impresora.png)

4. Escribe el nombre o la marca de la impresora en **Nombre**.
5. Pulsa **Guardar**.

![Formulario de una impresora nueva, con el campo Nombre marcado con el 4 y el botón Guardar con el 5](../Assets/imprimir-un-ticket-de-factura/05-nueva-impresora.png)

### Instalar la app

Al guardar, el programa genera la **API key** de la impresora y abre su ficha. Desde la pestaña **app** de esa misma pantalla tienes todo lo necesario: el botón **Descargar App** (1), la **URL** (2) y la **API key** (3) que debes escribir en la app, y el botón **Comprobar conexión con la app** (4).

![Pestaña app de la impresora, con el botón Descargar App marcado con el 1, la URL con el 2, la API key con el 3 y el botón Comprobar conexión con la app con el 4](../Assets/imprimir-un-ticket-de-factura/06-pestana-app.png)

1. Pulsa **Descargar App** y elige tu sistema: Windows 10/11 (64 bits), Mac Apple Silicon o Mac Intel, Linux (.deb, .rpm o .appImage) o Android (.apk).
2. Instala la app y ábrela.
3. Selecciona tu impresora, copia en la app la **URL** y la **API key** (cada una tiene un botón para copiarla) y pulsa **Probar conexión** en la app.
4. Deja la app abierta.
5. Vuelve al programa y pulsa **Comprobar conexión con la app** para confirmar que responde.

⚠️ La **URL** de la app debe ser exactamente la que se muestra en esta pestaña, que es la dirección con la que entras al programa.

## 🎨 Opciones de la impresora

En la ficha de la impresora puedes cambiar cómo se imprimen los tickets. Arriba tienes el **Nombre**, la **API key**, el **Usuario**, la **Fecha de creación**, los **Caracteres por línea** y la **Última conexión** (estos cinco últimos son de solo lectura). Debajo, las opciones se agrupan en cuatro bloques:

![Opciones de la impresora, con los bloques Diseño marcado con el 1, Cabecera con el 2, Pie de página con el 3 y Líneas con el 4](../Assets/imprimir-un-ticket-de-factura/07-opciones-impresora.png)

- **Diseño** (1): el **Tamaño fuente** y el **Tamaño fuente título**, y las casillas **Imprimir nombre corto de empresa** (en lugar del nombre completo), **Imprimir teléfono empresa**, **Imprimir recibos en facturas**, **Imprimir formas de pago**, **Imprimir logo**, **Imprimir dirección de envío** e **Imprimir datos del cliente** (dirección fiscal y NIF; si la desmarcas, solo se imprime el nombre del cliente).
- **Cabecera** (2): un texto que se imprime en la cabecera del ticket, tras los datos del documento, y su **Tamaño fuente**.
- **Pie de página** (3): un texto que se imprime al final del ticket, centrado, y su **Tamaño fuente**.
- **Líneas** (4): las casillas **Imprimir referencias**, **Imprimir descripciones**, **Imprimir cantidades**, **Imprimir precios en las líneas**, **Imprimir precios con IVA en las líneas**, **Imprimir descuentos**, **Imprimir importe neto en las líneas** e **Imprimir totales**.

Pulsa **Guardar** para aplicar los cambios.

### 🖼️ Logotipo en los tickets

No todas las impresoras admiten imágenes, así que el programa no envía ningún logotipo: imprime el que ya tiene guardado la propia impresora. Para guardarlo, usa la aplicación de configuración de tu impresora (la que suele instalarse con sus controladores). Después, marca la casilla **Imprimir logo** (1) y pulsa **Guardar**.

![Bloque Diseño de la impresora con la casilla Imprimir logo marcada con el 1](../Assets/imprimir-un-ticket-de-factura/08-imprimir-logo.png)

## 📋 Historial de tickets

La pestaña **Tickets** (1) de la impresora lista todos los tickets enviados a ella, con su usuario, título, si están impresos y el tiempo que tardaron en imprimirse. Con el botón **Filtros** (2) puedes quedarte con los de un periodo o con los impresos o pendientes de imprimir.

![Pestaña Tickets de la impresora marcada con el 1, con el botón Filtros marcado con el 2 y el listado de tickets](../Assets/imprimir-un-ticket-de-factura/09-historial-tickets.png)

## Ver también

- [Solución a problemas comunes al imprimir tickets](solucion-a-problemas-comunes-al-imprimir-tickets.md)
