Cuando pulsas imprimir, el programa guarda el ticket y avisa a la app FSPrinter por un canal de comunicación propio de tu instalación; la app, que debe estar abierta en el ordenador de la impresora, lo recoge y lo imprime. Casi todos los problemas se resuelven comprobando que la app y el programa usan el mismo canal y que la app está actualizada.

## ✅ Comprueba primero la conexión

1. Ve al **menú Administrador** → **Tickets**, abre tu impresora y entra en la pestaña **app**.
2. Pulsa **Comprobar conexión con la app**. Si todo va bien, verás el mensaje **La app fsprinter respondió correctamente**. Si no, verás **No se pudo conectar con la app fsprinter** seguido del motivo.
3. Fíjate en el **Canal websocket**: los cuatro últimos caracteres deben ser los mismos que muestra la app.

![Pestaña app de la impresora, con la pestaña marcada con el 1, el botón Comprobar conexión con la app con el 2 y el Canal websocket con el 3](../Assets/solucion-a-problemas-comunes-al-imprimir-tickets/01-comprobar-conexion.png)

Si la comprobación falla o el canal no coincide, busca tu caso en los apartados siguientes.

## 🟡 El botón de imprimir sale en amarillo y el ticket no sale

En la pantalla **Imprimir ticket**, el botón de tu impresora (1) se muestra en verde si la app ha dado señales de vida en los últimos 10 minutos, y en amarillo si no. Debajo aparecen el **Canal websocket** (2) y la fecha de la **Última conexión** (3).

![Pantalla Imprimir ticket con el botón amarillo marcado con el 1, el Canal websocket con el 2 y la Última conexión con el 3](../Assets/solucion-a-problemas-comunes-al-imprimir-tickets/02-estado-impresora.png)

**Causa**: la app está cerrada, sin conexión a internet o configurada para otra instalación.

**Solución**:

- Abre la app en el ordenador de la impresora y déjala abierta.
- Revisa que la impresora seleccionada en la app es la correcta y que está encendida y conectada.
- Comprueba la URL y la API key de la app (ver más abajo).

El ticket no se pierde: queda pendiente y se imprime cuando la app se conecte.

## 🔴 Aparece «Error al conectar al websocket»

Al abrir la pantalla **Imprimir ticket**, el programa intenta avisar a la app. Si no lo consigue, muestra un recuadro rojo con **Error al conectar al websocket**, el detalle del error y el botón **Descargar App**.

**Causa**: la app no está abierta o conectada, la app es antigua o no coincide la configuración.

**Solución**: sigue los pasos de **Comprueba primero la conexión** y los de los apartados siguientes. Si el aviso no desaparece, vuelve a descargar e instalar la última versión de la app.

## 🔗 La app está abierta pero no imprime

**Causa**: la URL o la API key que hay escritas en la app no son las de tu instalación. Si la URL es distinta (por ejemplo, `http` en lugar de `https`, otro puerto u otra carpeta), la app se conecta a otro canal y nunca recibe tus tickets.

**Solución**:

1. En la pestaña **app** de la impresora, copia la **URL** (1) con su botón de copiar. Debe ser exactamente la dirección con la que entras al programa.
2. Copia también la **API key** (2).
3. Pégalas en la app, sustituyendo lo que hubiera, y pulsa **Probar conexión** en la app.
4. Vuelve al programa y comprueba que el **Canal websocket** coincide.

![Pestaña app de la impresora, con la URL marcada con el 1 y la API key con el 2](../Assets/solucion-a-problemas-comunes-al-imprimir-tickets/03-url-y-api-key.png)

⚠️ Si usas el programa en tu propio ordenador (con la dirección `localhost`), el canal depende también de la API key de la primera impresora que creaste. Si la borras y creas otra, copia la nueva API key en la app.

## 🔄 La app es una versión antigua

**Causa**: las versiones antiguas de la app usaban un sistema de comunicación que ya no funciona, por lo que no reciben los tickets. El síntoma suele ser el recuadro rojo **Error al conectar al websocket**.

**Solución**:

1. Cierra la app.
2. En la pestaña **app** de la impresora, pulsa **Descargar App** y elige tu sistema. Siempre ofrece la última versión.
3. Instálala sobre la anterior y ábrela.
4. Escribe de nuevo la URL y la API key si te las pide y pulsa **Probar conexión**.

El título de la ventana de la app indica su versión.

## 🍎 En Mac, la app no se abre

**Causa**: la app para Mac no está firmada y el sistema la bloquea.

**Solución**: tras instalarla, abre el Terminal y ejecuta el comando que aparece en el aviso **Mac** de la pestaña **app** (que puedes copiar con su botón):

```
xattr -dr com.apple.quarantine /Applications/FSPrinter.app
```

![Aviso para Mac de la pestaña app, con el comando marcado](../Assets/solucion-a-problemas-comunes-al-imprimir-tickets/04-aviso-mac.png)

## 🧾 El ticket queda pendiente de imprimir

En la pestaña **Tickets** (1) de la impresora puedes ver todos los tickets enviados. La columna **Impreso** (2) indica **No** mientras la app no los ha imprimido. Si hay tickets pendientes, abre la app y comprueba que está conectada: los imprimirá al conectarse.

![Pestaña Tickets de la impresora, con la pestaña marcada con el 1 y la columna Impreso con el 2](../Assets/solucion-a-problemas-comunes-al-imprimir-tickets/05-tickets-pendientes.png)

## 🖼️ El ticket sale sin logotipo

El programa no envía imágenes: imprime el logotipo que tiene guardado la propia impresora. Guárdalo con la aplicación de configuración de tu impresora y marca la casilla **Imprimir logo** en la ficha de la impresora.

## Ver también

- [Imprimir un ticket de factura](imprimir-un-ticket-de-factura.md)
