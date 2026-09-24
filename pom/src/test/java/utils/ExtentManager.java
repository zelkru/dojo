package utils;

import com.aventstack.extentreports.ExtentReports;
import com.aventstack.extentreports.reporter.ExtentSparkReporter;
import com.aventstack.extentreports.reporter.configuration.Theme;

/**
 * Crea una unica instancia de ExtentReports para toda la suite,
 * con salida HTML en la carpeta reports/.
 */
public final class ExtentManager {

    private static ExtentReports instancia;

    private ExtentManager() {
    }

    public static synchronized ExtentReports obtenerInstancia() {
        if (instancia == null) {
            ExtentSparkReporter reporteSpark = new ExtentSparkReporter("reports/report.html");
            reporteSpark.config().setTheme(Theme.STANDARD);
            reporteSpark.config().setDocumentTitle("tix e2e");
            reporteSpark.config().setReportName("Casos de prueba de tix");

            instancia = new ExtentReports();
            instancia.attachReporter(reporteSpark);
            instancia.setSystemInfo("Aplicacion bajo prueba", "tix (sistema de boletos)");
            instancia.setSystemInfo("Framework", "Selenium WebDriver + TestNG");
        }
        return instancia;
    }
}
