package cr.technocr.web;

import java.sql.SQLException;
import java.util.regex.Pattern;

/** Traduce los errores de Oracle a mensajes claros para el usuario. */
public final class ErroresOracle {
    private static final Pattern NEGOCIO = Pattern.compile("ORA-20\\d{3}:\\s*([^\\n]*)");

    private ErroresOracle() {
    }

    /** Codigo de Oracle (por ejemplo 20005), o 0 si la falla no viene de la base de datos. */
    public static int codigo(Throwable error) {
        SQLException sql = sql(error);
        return sql == null ? 0 : sql.getErrorCode();
    }

    public static String mensaje(Throwable error) {
        SQLException sql = sql(error);
        if (sql == null) {
            return "No se pudo completar la operación. Revise los datos e intente de nuevo.";
        }
        int codigo = sql.getErrorCode();
        if (codigo >= 20000 && codigo <= 20999) {
            var m = NEGOCIO.matcher(sql.getMessage());
            return m.find() ? m.group(1).trim() + " (ORA-" + codigo + ")" : sql.getMessage();
        }
        String texto = switch (codigo) {
            case 1 -> "Ya existe un registro con ese valor.";
            case 60 -> "Dos operaciones se bloquearon entre sí y esta se canceló. Intente de nuevo.";
            case 1013 -> "Otra operación mantiene bloqueados estos datos. Intente de nuevo en un momento.";
            case 1017 -> "La base de datos rechazó las credenciales de la aplicación.";
            case 1438, 12899 -> "Un valor es demasiado grande para el campo.";
            case 2290 -> "Un valor incumple una restricción de la base de datos.";
            case 2291 -> "Un dato seleccionado no es válido.";
            default -> codigo == 0 || codigo >= 17000 || (codigo >= 12000 && codigo < 13000)
                    ? "No hay conexión con la base de datos. Intente más tarde."
                    : "La base de datos rechazó la operación.";
        };
        return texto + (codigo > 0 && codigo < 17000 ? String.format(" (ORA-%05d)", codigo) : "");
    }

    private static SQLException sql(Throwable error) {
        for (Throwable t = error; t != null; t = t.getCause()) {
            if (t instanceof SQLException s) {
                return s;
            }
        }
        return null;
    }
}
