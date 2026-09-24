# pom

End-to-end tests for [tix](../tix/): register, log in, buy tickets and check the history. Selenium, TestNG, Page Object Model, Extent Reports.

## Run

Needs JDK 17, Maven, Chrome, and tix running at <http://localhost:8080> with at least one event on sale.

```bash
mvn test
```

URL, admin account and step delay are in `src/test/resources/config.properties`. The report is written to `reports/report.html` and screenshots to `screenshots/`.
