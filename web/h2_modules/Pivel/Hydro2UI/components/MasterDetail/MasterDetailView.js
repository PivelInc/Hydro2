import H from "/h2_modules/Pivel/Hydro2/dom.js";

export class MasterDetail {
    _e;
    _baseEndpoint;
    _pages = [];
    _pageKeys = [];
    _activePageKey = null;
    _pageTriggerNodes = [];
    _nav = null;
    constructor(selector, baseEndpoint) {
        this._e = H.Nodes(selector);
        this._baseEndpoint = baseEndpoint;

        this._nav = this._e.Nodes(".master-nav");
        this._nav.Nodes(".collapse-control").AddEventHandler("click", this._toggleNavCollapse.bind(this));
        this._e.Nodes(".expandable>a").AddEventHandler("click", this._toggleNavSectionCollapse.bind(this));

        this._pageTriggerNodes = this._e.Nodes("[data-masterdetailtarget]");
        this._pageTriggerNodes.AddEventHandler("click", this._multiPageNavEventHandler.bind(this));
        this._pages = this._e.Nodes("[data-page]");
        this._pageKeys = this._pages.Data("page");

        this._pages._nodeList.forEach(element => {
            if (H.Nodes(element).HasClass("active") && this._activePageKey == null) {
                this._activePageKey = H.Nodes(element).Data("page");
            }

        });
        if (this._activePageKey == null) {
            this._activePageKey = this._pageKeys[0];
        }

        window.addEventListener("popstate", this._historyPopState.bind(this));
    }

    _toggleNavCollapse(event) {
        const isCollapsed = this._nav.HasClass("collapsed");
        if (isCollapsed) {
            this._nav.RemoveClass("collapsed");
        } else {
            this._nav.AddClass("collapsed");
        }
        this._nav.Nodes(".collapse-control").Attribute("aria-expanded", isCollapsed ? "true" : "false");
    }

    _toggleNavSectionCollapse(event) {
        event.preventDefault();
        var li = H.Nodes(event.target).Parent();
        var ul = H.Nodes(li.Nodes("ul")._nodeList[0]);
        var height = ul._nodeList[0].scrollHeight;
        if (li.HasClass("expanded")) {
            ul._nodeList[0].style.height = ""+height+"px";
            li.RemoveClass("expanded");
            setTimeout(function(){
                ul._nodeList[0].style.height = "";
            },10);
        } else {
            li.AddClass("expanded");
            ul._nodeList[0].style.height = ""+height+"px";
            setTimeout(function(){
                ul._nodeList[0].style.height = "";
            },500);
        }
    }

    _multiPageNavEventHandler(event) {
        event.preventDefault();
        var trigger = H.Nodes(event.target);
        var target = trigger.Data("masterdetailtarget");
        this.NavigateTo(target);
    }

    _historyPopState(event) {
        if (event.state == null) {
            return;
        }
        this.NavigateTo(event.state["key"]);
    }

    NavigateTo(pageKey) {
        if (this._pageKeys.length === 0) {
            return;
        }
        if (!this._pageKeys.includes(pageKey)) {
            pageKey = this._pageKeys[0];
        }
        this._pages.RemoveClass("active");
        this._e.Nodes("[data-page=\"" + pageKey + "\"]").AddClass("active");
        this._activePageKey = pageKey;
        this._pageTriggerNodes.RemoveClass("active");
        this._e.Nodes("[data-masterdetailtarget=\"" + pageKey + "\"]").AddClass("active");
        var k = pageKey;
        while (k.includes("/")) {
            // Expand ancestors from the outside in so nested sections receive their final height.
            k = k.substring(0, k.lastIndexOf("/"));
            this._e.Nodes("[data-masterdetailtarget=\"" + k + "\"]").Parent()
            var li = this._e.Nodes("[data-masterdetailtarget=\"" + k + "\"]").Parent();
            var ul = H.Nodes(li.Nodes("ul")._nodeList[0]);
            var height = ul._nodeList[0].scrollHeight;
            li.AddClass("expanded");
            ul._nodeList[0].style.height = ""+height+"px";
            setTimeout(function(){
                ul._nodeList[0].style.height = "";
            },500);
        }

        history.pushState({key:pageKey}, "", "/"+this._baseEndpoint+"/"+pageKey);
    }
}

class MasterDetailViewElement extends HTMLElement {
    connectedCallback() {
        if (this.controller) {
            return;
        }
        if (!this.dataset.baseEndpoint) {
            throw new Error("h2-master-detail requires a data-base-endpoint.");
        }
        this.controller = new MasterDetail(`#${this.id}`, this.dataset.baseEndpoint);
        this.controller.NavigateTo(this.dataset.defaultNode);
    }
}

customElements.define("h2-master-detail", MasterDetailViewElement);
