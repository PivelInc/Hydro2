import H from "/h2_modules/Pivel/Hydro2/dom.js";

export class MultiPageCard {
    _e;
    _pages = [];
    _pageIds = [];
    _activePageId = null;
    _pageTriggerNodes = [];
    constructor(selector) {
        this._e = H.Nodes(selector);

        this._pageTriggerNodes = this._e.Nodes("[data-multipagecardtarget]");
        this._pageTriggerNodes.AddEventHandler("click", this._multiPageNavEventHandler.bind(this));
        window.addEventListener("hashchange", this._onLocationHashChanged.bind(this));
        this._pages = this._e.Nodes(".card-page");
        this._pages._nodeList.forEach(element => {
            this._pageIds.push(element.id);
            if (H.Nodes(element).HasClass("active") && this._activePageId == null) {
                this._activePageId = element.id;
            }

        });
        if (this._activePageId == null) {
            this._activePageId = this._pages._nodeList[0].id;
        }

        if (location.hash != "") {
            this.NavigateTo(location.hash.substring(1));
        }
    }

    _onLocationHashChanged(event) {
        this._e._nodeList[0].scrollTop = 0;
        this._e._nodeList[0].scrollLeft = 0;
        if (location.hash != "") {
            this.NavigateTo(location.hash.substring(1));
        }
    }

    _multiPageNavEventHandler(event) {
        this.NavigateTo(H.Nodes(event.target).Data("multipagecardtarget"));
    }

    NavigateTo(targetId) {
        if (!this._pageIds.includes(targetId)) {
            return;
        }
        this._pages.RemoveClass("active");
        this._e.Nodes("#"+targetId).AddClass("active");
        window.location.hash = "#"+targetId;
        this._activePageId = targetId;
    }
}

class MultiPageCardElement extends HTMLElement {
    connectedCallback() {
        this.controller ??= new MultiPageCard(`#${this.id}`);
    }
}

customElements.define("h2-multi-page-card", MultiPageCardElement);