
package dev.zelkru.bus;

public class NodoBus {
    public Bus bus;
    public NodoBus siguiente;

    public NodoBus(Bus bus) {
        this.bus = bus;
        this.siguiente = null;
    }
}
