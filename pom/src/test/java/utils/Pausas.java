package utils;

/**
 * Pausas opcionales entre pasos para seguir con la vista la ejecucion en el
 * navegador. No afectan las validaciones. La duracion se controla con
 * demo.pause.ms en config.properties.
 */
public final class Pausas {

    private static final long DURACION_MS = Long.parseLong(
            ConfigReader.obtener("demo.pause.ms") != null ? ConfigReader.obtener("demo.pause.ms") : "0");

    private Pausas() {
    }

    public static void breve() {
        if (DURACION_MS <= 0) {
            return;
        }
        try {
            Thread.sleep(DURACION_MS);
        } catch (InterruptedException e) {
            Thread.currentThread().interrupt();
        }
    }
}
