# Agente Starlink (uno por sitio)

Corre en una PC (o mini PC) del sitio que esté **conectada a la red de esa antena** y encendida siempre.
Cada 5 minutos pide el estado a la antena y lo manda al sistema. Si el enlace se cae, el sistema lo marca
"Sin reporte" a los 15 minutos (el agente reporta por la misma antena).

1. En el sistema: **Configuración → Starlink → Registrar antena**. Copia la clave que aparece (solo se muestra una vez).
2. En la PC del sitio crea `C:\starlink\` y copia ahí `agente-starlink.ps1`.
3. Descarga `grpcurl.exe` para Windows x86_64 de https://github.com/fullstorydev/grpcurl/releases y ponlo en `C:\starlink\`.
4. Crea `C:\starlink\config.json`:
   ```json
   {"url": "https://TU-DOMINIO/starlink/reporte", "token": "LA-CLAVE-DE-ESTA-ANTENA"}
   ```
5. Prueba a mano (PowerShell como administrador):
   ```powershell
   powershell -NoProfile -ExecutionPolicy Bypass -File C:\starlink\agente-starlink.ps1; Get-Content C:\starlink\agente.log -Tail 1
   ```
   Debe escribir `CONECTADA` (o la causa del corte). En el sistema la antena pasa a "Conectada".
6. Prográmalo cada 5 minutos:
   ```powershell
   schtasks /Create /SC MINUTE /MO 5 /TN "Agente Starlink" /TR "powershell -NoProfile -ExecutionPolicy Bypass -File C:\starlink\agente-starlink.ps1" /RU SYSTEM /F
   ```

Si cambias de PC o se pierde la clave: **Nueva clave** en el sistema y actualiza `config.json`.
La consulta a la antena (192.168.100.1:9200) no es una API oficial de Starlink: una actualización de la antena podría cambiarla.
