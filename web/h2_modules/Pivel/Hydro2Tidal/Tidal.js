export class TidalHandler {
    constructor(event, onReceived) {
        this.event = event;
        this.onReceived = onReceived;
    }
}

export class Tidal {
    static _tidal = null;

    _socket;
    _token;
    _handlers = [];
    _subscriptions = new Set();
    _events = new Map();
    isConnected = false;

    constructor(url, token = null) {
        const endpoint = new URL(url, window.location.href);
        if (endpoint.protocol !== "ws:" && endpoint.protocol !== "wss:") {
            throw new TypeError("Tidal URL must use ws:// or wss://.");
        }

        this._token = token;
        this._socket = new WebSocket(endpoint);
        this._socket.addEventListener("open", this._onSocketOpen.bind(this));
        this._socket.addEventListener("message", this._onSocketMessage.bind(this));
        this._socket.addEventListener("close", this._onSocketClose.bind(this));
    }

    _onSocketOpen() {
        this.isConnected = true;
        if (this._token !== null) {
            this._socket.send(JSON.stringify({ token: this._token }));
            this._token = null;
        }
        for (const event of this._subscriptions) {
            this._send({ subscribe: [event] });
        }
        this.emit("connected");
        this.emit("ready");
    }

    _onSocketClose() {
        this.isConnected = false;
        this._socket = null;
        this.emit("disconnected");
    }

    _onSocketMessage(message) {
        let data;
        try {
            data = JSON.parse(message.data);
        } catch (error) {
            console.error("Tidal sent invalid JSON.", error);
            return;
        }

        if (typeof data !== "object" || data === null || !("event" in data)) {
            console.error("Tidal sent a message without an event name.", data);
            return;
        }

        for (const handler of this._handlers.filter(item => item.event === data.event)) {
            handler.onReceived(data);
        }
    }

    _send(message) {
        if (!this.isConnected || this._socket === null) {
            throw new Error("Tidal is not connected.");
        }
        this._socket.send(JSON.stringify(message));
    }

    publishEvent(event, data) {
        this._send({ event, data });
    }

    subscribeEvent(event) {
        if (this._subscriptions.has(event)) {
            return;
        }
        this._subscriptions.add(event);
        if (this.isConnected) {
            this._send({ subscribe: [event] });
        }
    }

    cleanSubscriptions() {
        const unused = [...this._subscriptions].filter(
            event => !this._handlers.some(handler => handler.event === event),
        );
        if (unused.length === 0) {
            return;
        }
        for (const event of unused) {
            this._subscriptions.delete(event);
        }
        if (this.isConnected) {
            this._send({ unsubscribe: unused });
        }
    }

    emit(event, ...payload) {
        for (const callback of this._events.get(event) ?? []) {
            queueMicrotask(() => callback(...payload));
        }
    }

    on(event, callback) {
        const listeners = this._events.get(event) ?? new Set();
        listeners.add(callback);
        this._events.set(event, listeners);
    }

    off(event, callback) {
        this._events.get(event)?.delete(callback);
    }

    static Connect(token, publicUrl = null) {
        if (this._tidal?.isConnected) {
            return this._tidal;
        }

        const url = publicUrl ?? `${window.location.protocol === "https:" ? "wss:" : "ws:"}//${window.location.host}/ws`;
        this._tidal = new Tidal(url, token);
        return this._tidal;
    }

    static Disconnect() {
        if (this._tidal === null) {
            return;
        }

        this._tidal._socket?.close();
        this._tidal = null;
    }

    static AddHandler(event, onReceived) {
        if (this._tidal === null) {
            throw new Error("Tidal is not initialized.");
        }

        const handler = new TidalHandler(event, onReceived);
        this._tidal._handlers.push(handler);
        this._tidal.subscribeEvent(event);
        return handler;
    }

    static RemoveHandler(handler) {
        if (this._tidal === null) {
            return;
        }

        this._tidal._handlers = this._tidal._handlers.filter(item => item !== handler);
        this._tidal.cleanSubscriptions();
    }

    static Publish(event, data) {
        if (this._tidal === null) {
            throw new Error("Tidal is not initialized.");
        }
        this._tidal.publishEvent(event, data);
    }
}
