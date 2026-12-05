import"./form-confirmation-CcXBbmJF.js";import"./aurora-form-validation-hOg6ArV9.js";/**!
 * Sortable 1.15.0
 * @author	RubaXa   <trash@rubaxa.org>
 * @author	owenm    <owen23355@gmail.com>
 * @license MIT
 */function us(s,a){var n=Object.keys(s);if(Object.getOwnPropertySymbols){var t=Object.getOwnPropertySymbols(s);a&&(t=t.filter(function(e){return Object.getOwnPropertyDescriptor(s,e).enumerable})),n.push.apply(n,t)}return n}function ea(s){for(var a=1;a<arguments.length;a++){var n=arguments[a]!=null?arguments[a]:{};a%2?us(Object(n),!0).forEach(function(t){Rs(s,t,n[t])}):Object.getOwnPropertyDescriptors?Object.defineProperties(s,Object.getOwnPropertyDescriptors(n)):us(Object(n)).forEach(function(t){Object.defineProperty(s,t,Object.getOwnPropertyDescriptor(n,t))})}return s}function Ra(s){"@babel/helpers - typeof";return typeof Symbol=="function"&&typeof Symbol.iterator=="symbol"?Ra=function(a){return typeof a}:Ra=function(a){return a&&typeof Symbol=="function"&&a.constructor===Symbol&&a!==Symbol.prototype?"symbol":typeof a},Ra(s)}function Rs(s,a,n){return a in s?Object.defineProperty(s,a,{value:n,enumerable:!0,configurable:!0,writable:!0}):s[a]=n,s}function ca(){return ca=Object.assign||function(s){for(var a=1;a<arguments.length;a++){var n=arguments[a];for(var t in n)Object.prototype.hasOwnProperty.call(n,t)&&(s[t]=n[t])}return s},ca.apply(this,arguments)}function Xs(s,a){if(s==null)return{};var n={},t=Object.keys(s),e,l;for(l=0;l<t.length;l++)e=t[l],!(a.indexOf(e)>=0)&&(n[e]=s[e]);return n}function js(s,a){if(s==null)return{};var n=Xs(s,a),t,e;if(Object.getOwnPropertySymbols){var l=Object.getOwnPropertySymbols(s);for(e=0;e<l.length;e++)t=l[e],!(a.indexOf(t)>=0)&&Object.prototype.propertyIsEnumerable.call(s,t)&&(n[t]=s[t])}return n}var Ys="1.15.0";function pa(s){if(typeof window<"u"&&window.navigator)return!!navigator.userAgent.match(s)}var ia=pa(/(?:Trident.*rv[ :]?11\.|msie|iemobile|Windows Phone)/i),La=pa(/Edge/i),vs=pa(/firefox/i),_a=pa(/safari/i)&&!pa(/chrome/i)&&!pa(/android/i),_s=pa(/iP(ad|od|hone)/i),Cs=pa(/chrome/i)&&pa(/android/i),Os={capture:!1,passive:!1};function C(s,a,n){s.addEventListener(a,n,!ia&&Os)}function _(s,a,n){s.removeEventListener(a,n,!ia&&Os)}function Wa(s,a){if(a){if(a[0]===">"&&(a=a.substring(1)),s)try{if(s.matches)return s.matches(a);if(s.msMatchesSelector)return s.msMatchesSelector(a);if(s.webkitMatchesSelector)return s.webkitMatchesSelector(a)}catch{return!1}return!1}}function Hs(s){return s.host&&s!==document&&s.host.nodeType?s.host:s.parentNode}function na(s,a,n,t){if(s){n=n||document;do{if(a!=null&&(a[0]===">"?s.parentNode===n&&Wa(s,a):Wa(s,a))||t&&s===n)return s;if(s===n)break}while(s=Hs(s))}return null}var bs=/\s+/g;function z(s,a,n){if(s&&a)if(s.classList)s.classList[n?"add":"remove"](a);else{var t=(" "+s.className+" ").replace(bs," ").replace(" "+a+" "," ");s.className=(t+(n?" "+a:"")).replace(bs," ")}}function g(s,a,n){var t=s&&s.style;if(t){if(n===void 0)return document.defaultView&&document.defaultView.getComputedStyle?n=document.defaultView.getComputedStyle(s,""):s.currentStyle&&(n=s.currentStyle),a===void 0?n:n[a];!(a in t)&&a.indexOf("webkit")===-1&&(a="-webkit-"+a),t[a]=n+(typeof n=="string"?"":"px")}}function wa(s,a){var n="";if(typeof s=="string")n=s;else do{var t=g(s,"transform");t&&t!=="none"&&(n=t+" "+n)}while(!a&&(s=s.parentNode));var e=window.DOMMatrix||window.WebKitCSSMatrix||window.CSSMatrix||window.MSCSSMatrix;return e&&new e(n)}function Ts(s,a,n){if(s){var t=s.getElementsByTagName(a),e=0,l=t.length;if(n)for(;e<l;e++)n(t[e],e);return t}return[]}function ta(){var s=document.scrollingElement;return s||document.documentElement}function F(s,a,n,t,e){if(!(!s.getBoundingClientRect&&s!==window)){var l,p,i,c,d,u,o;if(s!==window&&s.parentNode&&s!==ta()?(l=s.getBoundingClientRect(),p=l.top,i=l.left,c=l.bottom,d=l.right,u=l.height,o=l.width):(p=0,i=0,c=window.innerHeight,d=window.innerWidth,u=window.innerHeight,o=window.innerWidth),(a||n)&&s!==window&&(e=e||s.parentNode,!ia))do if(e&&e.getBoundingClientRect&&(g(e,"transform")!=="none"||n&&g(e,"position")!=="static")){var b=e.getBoundingClientRect();p-=b.top+parseInt(g(e,"border-top-width")),i-=b.left+parseInt(g(e,"border-left-width")),c=p+l.height,d=i+l.width;break}while(e=e.parentNode);if(t&&s!==window){var m=wa(e||s),v=m&&m.a,h=m&&m.d;m&&(p/=h,i/=v,o/=v,u/=h,c=p+u,d=i+o)}return{top:p,left:i,bottom:c,right:d,width:o,height:u}}}function ms(s,a,n){for(var t=ha(s,!0),e=F(s)[a];t;){var l=F(t)[n],p=void 0;if(p=e>=l,!p)return t;if(t===ta())break;t=ha(t,!1)}return!1}function ka(s,a,n,t){for(var e=0,l=0,p=s.children;l<p.length;){if(p[l].style.display!=="none"&&p[l]!==y.ghost&&(t||p[l]!==y.dragged)&&na(p[l],n.draggable,s,!1)){if(e===a)return p[l];e++}l++}return null}function ds(s,a){for(var n=s.lastElementChild;n&&(n===y.ghost||g(n,"display")==="none"||a&&!Wa(n,a));)n=n.previousElementSibling;return n||null}function K(s,a){var n=0;if(!s||!s.parentNode)return-1;for(;s=s.previousElementSibling;)s.nodeName.toUpperCase()!=="TEMPLATE"&&s!==y.clone&&(!a||Wa(s,a))&&n++;return n}function fs(s){var a=0,n=0,t=ta();if(s)do{var e=wa(s),l=e.a,p=e.d;a+=s.scrollLeft*l,n+=s.scrollTop*p}while(s!==t&&(s=s.parentNode));return[a,n]}function Ws(s,a){for(var n in s)if(s.hasOwnProperty(n)){for(var t in a)if(a.hasOwnProperty(t)&&a[t]===s[n][t])return Number(n)}return-1}function ha(s,a){if(!s||!s.getBoundingClientRect)return ta();var n=s,t=!1;do if(n.clientWidth<n.scrollWidth||n.clientHeight<n.scrollHeight){var e=g(n);if(n.clientWidth<n.scrollWidth&&(e.overflowX=="auto"||e.overflowX=="scroll")||n.clientHeight<n.scrollHeight&&(e.overflowY=="auto"||e.overflowY=="scroll")){if(!n.getBoundingClientRect||n===document.body)return ta();if(t||a)return n;t=!0}}while(n=n.parentNode);return ta()}function Us(s,a){if(s&&a)for(var n in a)a.hasOwnProperty(n)&&(s[n]=a[n]);return s}function Ja(s,a){return Math.round(s.top)===Math.round(a.top)&&Math.round(s.left)===Math.round(a.left)&&Math.round(s.height)===Math.round(a.height)&&Math.round(s.width)===Math.round(a.width)}var Ca;function As(s,a){return function(){if(!Ca){var n=arguments,t=this;n.length===1?s.call(t,n[0]):s.apply(t,n),Ca=setTimeout(function(){Ca=void 0},a)}}}function Gs(){clearTimeout(Ca),Ca=void 0}function Ls(s,a,n){s.scrollLeft+=a,s.scrollTop+=n}function Is(s){var a=window.Polymer,n=window.jQuery||window.Zepto;return a&&a.dom?a.dom(s).cloneNode(!0):n?n(s).clone(!0)[0]:s.cloneNode(!0)}var V="Sortable"+new Date().getTime();function zs(){var s=[],a;return{captureAnimationState:function(){if(s=[],!!this.options.animation){var t=[].slice.call(this.el.children);t.forEach(function(e){if(!(g(e,"display")==="none"||e===y.ghost)){s.push({target:e,rect:F(e)});var l=ea({},s[s.length-1].rect);if(e.thisAnimationDuration){var p=wa(e,!0);p&&(l.top-=p.f,l.left-=p.e)}e.fromRect=l}})}},addAnimationState:function(t){s.push(t)},removeAnimationState:function(t){s.splice(Ws(s,{target:t}),1)},animateAll:function(t){var e=this;if(!this.options.animation){clearTimeout(a),typeof t=="function"&&t();return}var l=!1,p=0;s.forEach(function(i){var c=0,d=i.target,u=d.fromRect,o=F(d),b=d.prevFromRect,m=d.prevToRect,v=i.rect,h=wa(d,!0);h&&(o.top-=h.f,o.left-=h.e),d.toRect=o,d.thisAnimationDuration&&Ja(b,o)&&!Ja(u,o)&&(v.top-o.top)/(v.left-o.left)===(u.top-o.top)/(u.left-o.left)&&(c=Vs(v,b,m,e.options)),Ja(o,u)||(d.prevFromRect=u,d.prevToRect=o,c||(c=e.options.animation),e.animate(d,v,o,c)),c&&(l=!0,p=Math.max(p,c),clearTimeout(d.animationResetTimer),d.animationResetTimer=setTimeout(function(){d.animationTime=0,d.prevFromRect=null,d.fromRect=null,d.prevToRect=null,d.thisAnimationDuration=null},c),d.thisAnimationDuration=c)}),clearTimeout(a),l?a=setTimeout(function(){typeof t=="function"&&t()},p):typeof t=="function"&&t(),s=[]},animate:function(t,e,l,p){if(p){g(t,"transition",""),g(t,"transform","");var i=wa(this.el),c=i&&i.a,d=i&&i.d,u=(e.left-l.left)/(c||1),o=(e.top-l.top)/(d||1);t.animatingX=!!u,t.animatingY=!!o,g(t,"transform","translate3d("+u+"px,"+o+"px,0)"),this.forRepaintDummy=$s(t),g(t,"transition","transform "+p+"ms"+(this.options.easing?" "+this.options.easing:"")),g(t,"transform","translate3d(0,0,0)"),typeof t.animated=="number"&&clearTimeout(t.animated),t.animated=setTimeout(function(){g(t,"transition",""),g(t,"transform",""),t.animated=!1,t.animatingX=!1,t.animatingY=!1},p)}}}}function $s(s){return s.offsetWidth}function Vs(s,a,n,t){return Math.sqrt(Math.pow(a.top-s.top,2)+Math.pow(a.left-s.left,2))/Math.sqrt(Math.pow(a.top-n.top,2)+Math.pow(a.left-n.left,2))*t.animation}var ma=[],Ka={initializeByDefault:!0},Ia={mount:function(a){for(var n in Ka)Ka.hasOwnProperty(n)&&!(n in a)&&(a[n]=Ka[n]);ma.forEach(function(t){if(t.pluginName===a.pluginName)throw"Sortable: Cannot mount plugin ".concat(a.pluginName," more than once")}),ma.push(a)},pluginEvent:function(a,n,t){var e=this;this.eventCanceled=!1,t.cancel=function(){e.eventCanceled=!0};var l=a+"Global";ma.forEach(function(p){n[p.pluginName]&&(n[p.pluginName][l]&&n[p.pluginName][l](ea({sortable:n},t)),n.options[p.pluginName]&&n[p.pluginName][a]&&n[p.pluginName][a](ea({sortable:n},t)))})},initializePlugins:function(a,n,t,e){ma.forEach(function(i){var c=i.pluginName;if(!(!a.options[c]&&!i.initializeByDefault)){var d=new i(a,n,a.options);d.sortable=a,d.options=a.options,a[c]=d,ca(t,d.defaults)}});for(var l in a.options)if(a.options.hasOwnProperty(l)){var p=this.modifyOption(a,l,a.options[l]);typeof p<"u"&&(a.options[l]=p)}},getEventProperties:function(a,n){var t={};return ma.forEach(function(e){typeof e.eventProperties=="function"&&ca(t,e.eventProperties.call(n[e.pluginName],a))}),t},modifyOption:function(a,n,t){var e;return ma.forEach(function(l){a[l.pluginName]&&l.optionListeners&&typeof l.optionListeners[n]=="function"&&(e=l.optionListeners[n].call(a[l.pluginName],t))}),e}};function Js(s){var a=s.sortable,n=s.rootEl,t=s.name,e=s.targetEl,l=s.cloneEl,p=s.toEl,i=s.fromEl,c=s.oldIndex,d=s.newIndex,u=s.oldDraggableIndex,o=s.newDraggableIndex,b=s.originalEvent,m=s.putSortable,v=s.extraEventProperties;if(a=a||n&&n[V],!!a){var h,E=a.options,S="on"+t.charAt(0).toUpperCase()+t.substr(1);window.CustomEvent&&!ia&&!La?h=new CustomEvent(t,{bubbles:!0,cancelable:!0}):(h=document.createEvent("Event"),h.initEvent(t,!0,!0)),h.to=p||n,h.from=i||n,h.item=e||n,h.clone=l,h.oldIndex=c,h.newIndex=d,h.oldDraggableIndex=u,h.newDraggableIndex=o,h.originalEvent=b,h.pullMode=m?m.lastPutMode:void 0;var f=ea(ea({},v),Ia.getEventProperties(t,a));for(var M in f)h[M]=f[M];n&&n.dispatchEvent(h),E[S]&&E[S].call(a,h)}}var Ks=["evt"],G=function(a,n){var t=arguments.length>2&&arguments[2]!==void 0?arguments[2]:{},e=t.evt,l=js(t,Ks);Ia.pluginEvent.bind(y)(a,n,ea({dragEl:r,parentEl:I,ghostEl:w,rootEl:A,nextEl:ba,lastDownEl:Xa,cloneEl:L,cloneHidden:ra,dragStarted:Sa,putSortable:R,activeSortable:y.active,originalEvent:e,oldIndex:ya,oldDraggableIndex:Oa,newIndex:$,newDraggableIndex:oa,hideGhostForTarget:Ms,unhideGhostForTarget:Fs,cloneNowHidden:function(){ra=!0},cloneNowShown:function(){ra=!1},dispatchSortableEvent:function(i){U({sortable:n,name:i,originalEvent:e})}},l))};function U(s){Js(ea({putSortable:R,cloneEl:L,targetEl:r,rootEl:A,oldIndex:ya,oldDraggableIndex:Oa,newIndex:$,newDraggableIndex:oa},s))}var r,I,w,A,ba,Xa,L,ra,ya,$,Oa,oa,Na,R,ga=!1,Ua=!1,Ga=[],ua,Q,Za,Qa,gs,ys,Sa,fa,Ta,Aa=!1,Ma=!1,ja,H,as=[],ls=!1,za=[],Va=typeof document<"u",Fa=_s,ws=La||ia?"cssFloat":"float",Zs=Va&&!Cs&&!_s&&"draggable"in document.createElement("div"),qs=(function(){if(Va){if(ia)return!1;var s=document.createElement("x");return s.style.cssText="pointer-events:auto",s.style.pointerEvents==="auto"}})(),Ps=function(a,n){var t=g(a),e=parseInt(t.width)-parseInt(t.paddingLeft)-parseInt(t.paddingRight)-parseInt(t.borderLeftWidth)-parseInt(t.borderRightWidth),l=ka(a,0,n),p=ka(a,1,n),i=l&&g(l),c=p&&g(p),d=i&&parseInt(i.marginLeft)+parseInt(i.marginRight)+F(l).width,u=c&&parseInt(c.marginLeft)+parseInt(c.marginRight)+F(p).width;if(t.display==="flex")return t.flexDirection==="column"||t.flexDirection==="column-reverse"?"vertical":"horizontal";if(t.display==="grid")return t.gridTemplateColumns.split(" ").length<=1?"vertical":"horizontal";if(l&&i.float&&i.float!=="none"){var o=i.float==="left"?"left":"right";return p&&(c.clear==="both"||c.clear===o)?"vertical":"horizontal"}return l&&(i.display==="block"||i.display==="flex"||i.display==="table"||i.display==="grid"||d>=e&&t[ws]==="none"||p&&t[ws]==="none"&&d+u>e)?"vertical":"horizontal"},Qs=function(a,n,t){var e=t?a.left:a.top,l=t?a.right:a.bottom,p=t?a.width:a.height,i=t?n.left:n.top,c=t?n.right:n.bottom,d=t?n.width:n.height;return e===i||l===c||e+p/2===i+d/2},an=function(a,n){var t;return Ga.some(function(e){var l=e[V].options.emptyInsertThreshold;if(!(!l||ds(e))){var p=F(e),i=a>=p.left-l&&a<=p.right+l,c=n>=p.top-l&&n<=p.bottom+l;if(i&&c)return t=e}}),t},Ns=function(a){function n(l,p){return function(i,c,d,u){var o=i.options.group.name&&c.options.group.name&&i.options.group.name===c.options.group.name;if(l==null&&(p||o))return!0;if(l==null||l===!1)return!1;if(p&&l==="clone")return l;if(typeof l=="function")return n(l(i,c,d,u),p)(i,c,d,u);var b=(p?i:c).options.group.name;return l===!0||typeof l=="string"&&l===b||l.join&&l.indexOf(b)>-1}}var t={},e=a.group;(!e||Ra(e)!="object")&&(e={name:e}),t.name=e.name,t.checkPull=n(e.pull,!0),t.checkPut=n(e.put),t.revertClone=e.revertClone,a.group=t},Ms=function(){!qs&&w&&g(w,"display","none")},Fs=function(){!qs&&w&&g(w,"display","")};Va&&!Cs&&document.addEventListener("click",function(s){if(Ua)return s.preventDefault(),s.stopPropagation&&s.stopPropagation(),s.stopImmediatePropagation&&s.stopImmediatePropagation(),Ua=!1,!1},!0);var va=function(a){if(r){a=a.touches?a.touches[0]:a;var n=an(a.clientX,a.clientY);if(n){var t={};for(var e in a)a.hasOwnProperty(e)&&(t[e]=a[e]);t.target=t.rootEl=n,t.preventDefault=void 0,t.stopPropagation=void 0,n[V]._onDragOver(t)}}},sn=function(a){r&&r.parentNode[V]._isOutsideThisEl(a.target)};function y(s,a){if(!(s&&s.nodeType&&s.nodeType===1))throw"Sortable: `el` must be an HTMLElement, not ".concat({}.toString.call(s));this.el=s,this.options=a=ca({},a),s[V]=this;var n={group:null,sort:!0,disabled:!1,store:null,handle:null,draggable:/^[uo]l$/i.test(s.nodeName)?">li":">*",swapThreshold:1,invertSwap:!1,invertedSwapThreshold:null,removeCloneOnHide:!0,direction:function(){return Ps(s,this.options)},ghostClass:"sortable-ghost",chosenClass:"sortable-chosen",dragClass:"sortable-drag",ignore:"a, img",filter:null,preventOnFilter:!0,animation:0,easing:null,setData:function(p,i){p.setData("Text",i.textContent)},dropBubble:!1,dragoverBubble:!1,dataIdAttr:"data-id",delay:0,delayOnTouchOnly:!1,touchStartThreshold:(Number.parseInt?Number:window).parseInt(window.devicePixelRatio,10)||1,forceFallback:!1,fallbackClass:"sortable-fallback",fallbackOnBody:!1,fallbackTolerance:0,fallbackOffset:{x:0,y:0},supportPointer:y.supportPointer!==!1&&"PointerEvent"in window&&!_a,emptyInsertThreshold:5};Ia.initializePlugins(this,s,n);for(var t in n)!(t in a)&&(a[t]=n[t]);Ns(a);for(var e in this)e.charAt(0)==="_"&&typeof this[e]=="function"&&(this[e]=this[e].bind(this));this.nativeDraggable=a.forceFallback?!1:Zs,this.nativeDraggable&&(this.options.touchStartThreshold=1),a.supportPointer?C(s,"pointerdown",this._onTapStart):(C(s,"mousedown",this._onTapStart),C(s,"touchstart",this._onTapStart)),this.nativeDraggable&&(C(s,"dragover",this),C(s,"dragenter",this)),Ga.push(this.el),a.store&&a.store.get&&this.sort(a.store.get(this)||[]),ca(this,zs())}y.prototype={constructor:y,_isOutsideThisEl:function(a){!this.el.contains(a)&&a!==this.el&&(fa=null)},_getDirection:function(a,n){return typeof this.options.direction=="function"?this.options.direction.call(this,a,n,r):this.options.direction},_onTapStart:function(a){if(a.cancelable){var n=this,t=this.el,e=this.options,l=e.preventOnFilter,p=a.type,i=a.touches&&a.touches[0]||a.pointerType&&a.pointerType==="touch"&&a,c=(i||a).target,d=a.target.shadowRoot&&(a.path&&a.path[0]||a.composedPath&&a.composedPath()[0])||c,u=e.filter;if(on(t),!r&&!(/mousedown|pointerdown/.test(p)&&a.button!==0||e.disabled)&&!d.isContentEditable&&!(!this.nativeDraggable&&_a&&c&&c.tagName.toUpperCase()==="SELECT")&&(c=na(c,e.draggable,t,!1),!(c&&c.animated)&&Xa!==c)){if(ya=K(c),Oa=K(c,e.draggable),typeof u=="function"){if(u.call(this,a,c,this)){U({sortable:n,rootEl:d,name:"filter",targetEl:c,toEl:t,fromEl:t}),G("filter",n,{evt:a}),l&&a.cancelable&&a.preventDefault();return}}else if(u&&(u=u.split(",").some(function(o){if(o=na(d,o.trim(),t,!1),o)return U({sortable:n,rootEl:o,name:"filter",targetEl:c,fromEl:t,toEl:t}),G("filter",n,{evt:a}),!0}),u)){l&&a.cancelable&&a.preventDefault();return}e.handle&&!na(d,e.handle,t,!1)||this._prepareDragStart(a,i,c)}}},_prepareDragStart:function(a,n,t){var e=this,l=e.el,p=e.options,i=l.ownerDocument,c;if(t&&!r&&t.parentNode===l){var d=F(t);if(A=l,r=t,I=r.parentNode,ba=r.nextSibling,Xa=t,Na=p.group,y.dragged=r,ua={target:r,clientX:(n||a).clientX,clientY:(n||a).clientY},gs=ua.clientX-d.left,ys=ua.clientY-d.top,this._lastX=(n||a).clientX,this._lastY=(n||a).clientY,r.style["will-change"]="all",c=function(){if(G("delayEnded",e,{evt:a}),y.eventCanceled){e._onDrop();return}e._disableDelayedDragEvents(),!vs&&e.nativeDraggable&&(r.draggable=!0),e._triggerDragStart(a,n),U({sortable:e,name:"choose",originalEvent:a}),z(r,p.chosenClass,!0)},p.ignore.split(",").forEach(function(u){Ts(r,u.trim(),ss)}),C(i,"dragover",va),C(i,"mousemove",va),C(i,"touchmove",va),C(i,"mouseup",e._onDrop),C(i,"touchend",e._onDrop),C(i,"touchcancel",e._onDrop),vs&&this.nativeDraggable&&(this.options.touchStartThreshold=4,r.draggable=!0),G("delayStart",this,{evt:a}),p.delay&&(!p.delayOnTouchOnly||n)&&(!this.nativeDraggable||!(La||ia))){if(y.eventCanceled){this._onDrop();return}C(i,"mouseup",e._disableDelayedDrag),C(i,"touchend",e._disableDelayedDrag),C(i,"touchcancel",e._disableDelayedDrag),C(i,"mousemove",e._delayedDragTouchMoveHandler),C(i,"touchmove",e._delayedDragTouchMoveHandler),p.supportPointer&&C(i,"pointermove",e._delayedDragTouchMoveHandler),e._dragStartTimer=setTimeout(c,p.delay)}else c()}},_delayedDragTouchMoveHandler:function(a){var n=a.touches?a.touches[0]:a;Math.max(Math.abs(n.clientX-this._lastX),Math.abs(n.clientY-this._lastY))>=Math.floor(this.options.touchStartThreshold/(this.nativeDraggable&&window.devicePixelRatio||1))&&this._disableDelayedDrag()},_disableDelayedDrag:function(){r&&ss(r),clearTimeout(this._dragStartTimer),this._disableDelayedDragEvents()},_disableDelayedDragEvents:function(){var a=this.el.ownerDocument;_(a,"mouseup",this._disableDelayedDrag),_(a,"touchend",this._disableDelayedDrag),_(a,"touchcancel",this._disableDelayedDrag),_(a,"mousemove",this._delayedDragTouchMoveHandler),_(a,"touchmove",this._delayedDragTouchMoveHandler),_(a,"pointermove",this._delayedDragTouchMoveHandler)},_triggerDragStart:function(a,n){n=n||a.pointerType=="touch"&&a,!this.nativeDraggable||n?this.options.supportPointer?C(document,"pointermove",this._onTouchMove):n?C(document,"touchmove",this._onTouchMove):C(document,"mousemove",this._onTouchMove):(C(r,"dragend",this),C(A,"dragstart",this._onDragStart));try{document.selection?Ya(function(){document.selection.empty()}):window.getSelection().removeAllRanges()}catch{}},_dragStarted:function(a,n){if(ga=!1,A&&r){G("dragStarted",this,{evt:n}),this.nativeDraggable&&C(document,"dragover",sn);var t=this.options;!a&&z(r,t.dragClass,!1),z(r,t.ghostClass,!0),y.active=this,a&&this._appendGhost(),U({sortable:this,name:"start",originalEvent:n})}else this._nulling()},_emulateDragOver:function(){if(Q){this._lastX=Q.clientX,this._lastY=Q.clientY,Ms();for(var a=document.elementFromPoint(Q.clientX,Q.clientY),n=a;a&&a.shadowRoot&&(a=a.shadowRoot.elementFromPoint(Q.clientX,Q.clientY),a!==n);)n=a;if(r.parentNode[V]._isOutsideThisEl(a),n)do{if(n[V]){var t=void 0;if(t=n[V]._onDragOver({clientX:Q.clientX,clientY:Q.clientY,target:a,rootEl:n}),t&&!this.options.dragoverBubble)break}a=n}while(n=n.parentNode);Fs()}},_onTouchMove:function(a){if(ua){var n=this.options,t=n.fallbackTolerance,e=n.fallbackOffset,l=a.touches?a.touches[0]:a,p=w&&wa(w,!0),i=w&&p&&p.a,c=w&&p&&p.d,d=Fa&&H&&fs(H),u=(l.clientX-ua.clientX+e.x)/(i||1)+(d?d[0]-as[0]:0)/(i||1),o=(l.clientY-ua.clientY+e.y)/(c||1)+(d?d[1]-as[1]:0)/(c||1);if(!y.active&&!ga){if(t&&Math.max(Math.abs(l.clientX-this._lastX),Math.abs(l.clientY-this._lastY))<t)return;this._onDragStart(a,!0)}if(w){p?(p.e+=u-(Za||0),p.f+=o-(Qa||0)):p={a:1,b:0,c:0,d:1,e:u,f:o};var b="matrix(".concat(p.a,",").concat(p.b,",").concat(p.c,",").concat(p.d,",").concat(p.e,",").concat(p.f,")");g(w,"webkitTransform",b),g(w,"mozTransform",b),g(w,"msTransform",b),g(w,"transform",b),Za=u,Qa=o,Q=l}a.cancelable&&a.preventDefault()}},_appendGhost:function(){if(!w){var a=this.options.fallbackOnBody?document.body:A,n=F(r,!0,Fa,!0,a),t=this.options;if(Fa){for(H=a;g(H,"position")==="static"&&g(H,"transform")==="none"&&H!==document;)H=H.parentNode;H!==document.body&&H!==document.documentElement?(H===document&&(H=ta()),n.top+=H.scrollTop,n.left+=H.scrollLeft):H=ta(),as=fs(H)}w=r.cloneNode(!0),z(w,t.ghostClass,!1),z(w,t.fallbackClass,!0),z(w,t.dragClass,!0),g(w,"transition",""),g(w,"transform",""),g(w,"box-sizing","border-box"),g(w,"margin",0),g(w,"top",n.top),g(w,"left",n.left),g(w,"width",n.width),g(w,"height",n.height),g(w,"opacity","0.8"),g(w,"position",Fa?"absolute":"fixed"),g(w,"zIndex","100000"),g(w,"pointerEvents","none"),y.ghost=w,a.appendChild(w),g(w,"transform-origin",gs/parseInt(w.style.width)*100+"% "+ys/parseInt(w.style.height)*100+"%")}},_onDragStart:function(a,n){var t=this,e=a.dataTransfer,l=t.options;if(G("dragStart",this,{evt:a}),y.eventCanceled){this._onDrop();return}G("setupClone",this),y.eventCanceled||(L=Is(r),L.removeAttribute("id"),L.draggable=!1,L.style["will-change"]="",this._hideClone(),z(L,this.options.chosenClass,!1),y.clone=L),t.cloneId=Ya(function(){G("clone",t),!y.eventCanceled&&(t.options.removeCloneOnHide||A.insertBefore(L,r),t._hideClone(),U({sortable:t,name:"clone"}))}),!n&&z(r,l.dragClass,!0),n?(Ua=!0,t._loopId=setInterval(t._emulateDragOver,50)):(_(document,"mouseup",t._onDrop),_(document,"touchend",t._onDrop),_(document,"touchcancel",t._onDrop),e&&(e.effectAllowed="move",l.setData&&l.setData.call(t,e,r)),C(document,"drop",t),g(r,"transform","translateZ(0)")),ga=!0,t._dragStartId=Ya(t._dragStarted.bind(t,n,a)),C(document,"selectstart",t),Sa=!0,_a&&g(document.body,"user-select","none")},_onDragOver:function(a){var n=this.el,t=a.target,e,l,p,i=this.options,c=i.group,d=y.active,u=Na===c,o=i.sort,b=R||d,m,v=this,h=!1;if(ls)return;function E(Y,la){G(Y,v,ea({evt:a,isOwner:u,axis:m?"vertical":"horizontal",revert:p,dragRect:e,targetRect:l,canSort:o,fromSortable:b,target:t,completed:f,onMove:function(Ea,Pa){return Ba(A,n,r,e,Ea,F(Ea),a,Pa)},changed:M},la))}function S(){E("dragOverAnimationCapture"),v.captureAnimationState(),v!==b&&b.captureAnimationState()}function f(Y){return E("dragOverCompleted",{insertion:Y}),Y&&(u?d._hideClone():d._showClone(v),v!==b&&(z(r,R?R.options.ghostClass:d.options.ghostClass,!1),z(r,i.ghostClass,!0)),R!==v&&v!==y.active?R=v:v===y.active&&R&&(R=null),b===v&&(v._ignoreWhileAnimating=t),v.animateAll(function(){E("dragOverAnimationComplete"),v._ignoreWhileAnimating=null}),v!==b&&(b.animateAll(),b._ignoreWhileAnimating=null)),(t===r&&!r.animated||t===n&&!t.animated)&&(fa=null),!i.dragoverBubble&&!a.rootEl&&t!==document&&(r.parentNode[V]._isOutsideThisEl(a.target),!Y&&va(a)),!i.dragoverBubble&&a.stopPropagation&&a.stopPropagation(),h=!0}function M(){$=K(r),oa=K(r,i.draggable),U({sortable:v,name:"change",toEl:n,newIndex:$,newDraggableIndex:oa,originalEvent:a})}if(a.preventDefault!==void 0&&a.cancelable&&a.preventDefault(),t=na(t,i.draggable,n,!0),E("dragOver"),y.eventCanceled)return h;if(r.contains(a.target)||t.animated&&t.animatingX&&t.animatingY||v._ignoreWhileAnimating===t)return f(!1);if(Ua=!1,d&&!i.disabled&&(u?o||(p=I!==A):R===this||(this.lastPutMode=Na.checkPull(this,d,r,a))&&c.checkPut(this,d,r,a))){if(m=this._getDirection(a,t)==="vertical",e=F(r),E("dragOverValid"),y.eventCanceled)return h;if(p)return I=A,S(),this._hideClone(),E("revert"),y.eventCanceled||(ba?A.insertBefore(r,ba):A.appendChild(r)),f(!0);var P=ds(n,i.draggable);if(!P||ln(a,m,this)&&!P.animated){if(P===r)return f(!1);if(P&&n===a.target&&(t=P),t&&(l=F(t)),Ba(A,n,r,e,t,l,a,!!t)!==!1)return S(),P&&P.nextSibling?n.insertBefore(r,P.nextSibling):n.appendChild(r),I=n,M(),f(!0)}else if(P&&en(a,m,this)){var W=ka(n,0,i,!0);if(W===r)return f(!1);if(t=W,l=F(t),Ba(A,n,r,e,t,l,a,!1)!==!1)return S(),n.insertBefore(r,W),I=n,M(),f(!0)}else if(t.parentNode===n){l=F(t);var O=0,Z,aa=r.parentNode!==n,X=!Qs(r.animated&&r.toRect||e,t.animated&&t.toRect||l,m),da=m?"top":"left",J=ms(t,"top","top")||ms(r,"top","top"),D=J?J.scrollTop:void 0;fa!==t&&(Z=l[da],Aa=!1,Ma=!X&&i.invertSwap||aa),O=pn(a,t,l,m,X?1:i.swapThreshold,i.invertedSwapThreshold==null?i.swapThreshold:i.invertedSwapThreshold,Ma,fa===t);var k;if(O!==0){var q=K(r);do q-=O,k=I.children[q];while(k&&(g(k,"display")==="none"||k===w))}if(O===0||k===t)return f(!1);fa=t,Ta=O;var j=t.nextElementSibling,T=!1;T=O===1;var B=Ba(A,n,r,e,t,l,a,T);if(B!==!1)return(B===1||B===-1)&&(T=B===1),ls=!0,setTimeout(tn,30),S(),T&&!j?n.appendChild(r):t.parentNode.insertBefore(r,T?j:t),J&&Ls(J,0,D-J.scrollTop),I=r.parentNode,Z!==void 0&&!Ma&&(ja=Math.abs(Z-F(t)[da])),M(),f(!0)}if(n.contains(r))return f(!1)}return!1},_ignoreWhileAnimating:null,_offMoveEvents:function(){_(document,"mousemove",this._onTouchMove),_(document,"touchmove",this._onTouchMove),_(document,"pointermove",this._onTouchMove),_(document,"dragover",va),_(document,"mousemove",va),_(document,"touchmove",va)},_offUpEvents:function(){var a=this.el.ownerDocument;_(a,"mouseup",this._onDrop),_(a,"touchend",this._onDrop),_(a,"pointerup",this._onDrop),_(a,"touchcancel",this._onDrop),_(document,"selectstart",this)},_onDrop:function(a){var n=this.el,t=this.options;if($=K(r),oa=K(r,t.draggable),G("drop",this,{evt:a}),I=r&&r.parentNode,$=K(r),oa=K(r,t.draggable),y.eventCanceled){this._nulling();return}ga=!1,Ma=!1,Aa=!1,clearInterval(this._loopId),clearTimeout(this._dragStartTimer),ps(this.cloneId),ps(this._dragStartId),this.nativeDraggable&&(_(document,"drop",this),_(n,"dragstart",this._onDragStart)),this._offMoveEvents(),this._offUpEvents(),_a&&g(document.body,"user-select",""),g(r,"transform",""),a&&(Sa&&(a.cancelable&&a.preventDefault(),!t.dropBubble&&a.stopPropagation()),w&&w.parentNode&&w.parentNode.removeChild(w),(A===I||R&&R.lastPutMode!=="clone")&&L&&L.parentNode&&L.parentNode.removeChild(L),r&&(this.nativeDraggable&&_(r,"dragend",this),ss(r),r.style["will-change"]="",Sa&&!ga&&z(r,R?R.options.ghostClass:this.options.ghostClass,!1),z(r,this.options.chosenClass,!1),U({sortable:this,name:"unchoose",toEl:I,newIndex:null,newDraggableIndex:null,originalEvent:a}),A!==I?($>=0&&(U({rootEl:I,name:"add",toEl:I,fromEl:A,originalEvent:a}),U({sortable:this,name:"remove",toEl:I,originalEvent:a}),U({rootEl:I,name:"sort",toEl:I,fromEl:A,originalEvent:a}),U({sortable:this,name:"sort",toEl:I,originalEvent:a})),R&&R.save()):$!==ya&&$>=0&&(U({sortable:this,name:"update",toEl:I,originalEvent:a}),U({sortable:this,name:"sort",toEl:I,originalEvent:a})),y.active&&(($==null||$===-1)&&($=ya,oa=Oa),U({sortable:this,name:"end",toEl:I,originalEvent:a}),this.save()))),this._nulling()},_nulling:function(){G("nulling",this),A=r=I=w=ba=L=Xa=ra=ua=Q=Sa=$=oa=ya=Oa=fa=Ta=R=Na=y.dragged=y.ghost=y.clone=y.active=null,za.forEach(function(a){a.checked=!0}),za.length=Za=Qa=0},handleEvent:function(a){switch(a.type){case"drop":case"dragend":this._onDrop(a);break;case"dragenter":case"dragover":r&&(this._onDragOver(a),nn(a));break;case"selectstart":a.preventDefault();break}},toArray:function(){for(var a=[],n,t=this.el.children,e=0,l=t.length,p=this.options;e<l;e++)n=t[e],na(n,p.draggable,this.el,!1)&&a.push(n.getAttribute(p.dataIdAttr)||dn(n));return a},sort:function(a,n){var t={},e=this.el;this.toArray().forEach(function(l,p){var i=e.children[p];na(i,this.options.draggable,e,!1)&&(t[l]=i)},this),n&&this.captureAnimationState(),a.forEach(function(l){t[l]&&(e.removeChild(t[l]),e.appendChild(t[l]))}),n&&this.animateAll()},save:function(){var a=this.options.store;a&&a.set&&a.set(this)},closest:function(a,n){return na(a,n||this.options.draggable,this.el,!1)},option:function(a,n){var t=this.options;if(n===void 0)return t[a];var e=Ia.modifyOption(this,a,n);typeof e<"u"?t[a]=e:t[a]=n,a==="group"&&Ns(t)},destroy:function(){G("destroy",this);var a=this.el;a[V]=null,_(a,"mousedown",this._onTapStart),_(a,"touchstart",this._onTapStart),_(a,"pointerdown",this._onTapStart),this.nativeDraggable&&(_(a,"dragover",this),_(a,"dragenter",this)),Array.prototype.forEach.call(a.querySelectorAll("[draggable]"),function(n){n.removeAttribute("draggable")}),this._onDrop(),this._disableDelayedDragEvents(),Ga.splice(Ga.indexOf(this.el),1),this.el=a=null},_hideClone:function(){if(!ra){if(G("hideClone",this),y.eventCanceled)return;g(L,"display","none"),this.options.removeCloneOnHide&&L.parentNode&&L.parentNode.removeChild(L),ra=!0}},_showClone:function(a){if(a.lastPutMode!=="clone"){this._hideClone();return}if(ra){if(G("showClone",this),y.eventCanceled)return;r.parentNode==A&&!this.options.group.revertClone?A.insertBefore(L,r):ba?A.insertBefore(L,ba):A.appendChild(L),this.options.group.revertClone&&this.animate(r,L),g(L,"display",""),ra=!1}}};function nn(s){s.dataTransfer&&(s.dataTransfer.dropEffect="move"),s.cancelable&&s.preventDefault()}function Ba(s,a,n,t,e,l,p,i){var c,d=s[V],u=d.options.onMove,o;return window.CustomEvent&&!ia&&!La?c=new CustomEvent("move",{bubbles:!0,cancelable:!0}):(c=document.createEvent("Event"),c.initEvent("move",!0,!0)),c.to=a,c.from=s,c.dragged=n,c.draggedRect=t,c.related=e||a,c.relatedRect=l||F(a),c.willInsertAfter=i,c.originalEvent=p,s.dispatchEvent(c),u&&(o=u.call(d,c,p)),o}function ss(s){s.draggable=!1}function tn(){ls=!1}function en(s,a,n){var t=F(ka(n.el,0,n.options,!0)),e=10;return a?s.clientX<t.left-e||s.clientY<t.top&&s.clientX<t.right:s.clientY<t.top-e||s.clientY<t.bottom&&s.clientX<t.left}function ln(s,a,n){var t=F(ds(n.el,n.options.draggable)),e=10;return a?s.clientX>t.right+e||s.clientX<=t.right&&s.clientY>t.bottom&&s.clientX>=t.left:s.clientX>t.right&&s.clientY>t.top||s.clientX<=t.right&&s.clientY>t.bottom+e}function pn(s,a,n,t,e,l,p,i){var c=t?s.clientY:s.clientX,d=t?n.height:n.width,u=t?n.top:n.left,o=t?n.bottom:n.right,b=!1;if(!p){if(i&&ja<d*e){if(!Aa&&(Ta===1?c>u+d*l/2:c<o-d*l/2)&&(Aa=!0),Aa)b=!0;else if(Ta===1?c<u+ja:c>o-ja)return-Ta}else if(c>u+d*(1-e)/2&&c<o-d*(1-e)/2)return cn(a)}return b=b||p,b&&(c<u+d*l/2||c>o-d*l/2)?c>u+d/2?1:-1:0}function cn(s){return K(r)<K(s)?1:-1}function dn(s){for(var a=s.tagName+s.className+s.src+s.href+s.textContent,n=a.length,t=0;n--;)t+=a.charCodeAt(n);return t.toString(36)}function on(s){za.length=0;for(var a=s.getElementsByTagName("input"),n=a.length;n--;){var t=a[n];t.checked&&za.push(t)}}function Ya(s){return setTimeout(s,0)}function ps(s){return clearTimeout(s)}Va&&C(document,"touchmove",function(s){(y.active||ga)&&s.cancelable&&s.preventDefault()});y.utils={on:C,off:_,css:g,find:Ts,is:function(a,n){return!!na(a,n,a,!1)},extend:Us,throttle:As,closest:na,toggleClass:z,clone:Is,index:K,nextTick:Ya,cancelNextTick:ps,detectDirection:Ps,getChild:ka};y.get=function(s){return s[V]};y.mount=function(){for(var s=arguments.length,a=new Array(s),n=0;n<s;n++)a[n]=arguments[n];a[0].constructor===Array&&(a=a[0]),a.forEach(function(t){if(!t.prototype||!t.prototype.constructor)throw"Sortable: Mounted plugin must be a constructor function, not ".concat({}.toString.call(t));t.utils&&(y.utils=ea(ea({},y.utils),t.utils)),Ia.mount(t)})};y.create=function(s,a){return new y(s,a)};y.version=Ys;var N=[],xa,cs,is=!1,ns,ts,$a,Da;function rn(){function s(){this.defaults={scroll:!0,forceAutoScrollFallback:!1,scrollSensitivity:30,scrollSpeed:10,bubbleScroll:!0};for(var a in this)a.charAt(0)==="_"&&typeof this[a]=="function"&&(this[a]=this[a].bind(this))}return s.prototype={dragStarted:function(n){var t=n.originalEvent;this.sortable.nativeDraggable?C(document,"dragover",this._handleAutoScroll):this.options.supportPointer?C(document,"pointermove",this._handleFallbackAutoScroll):t.touches?C(document,"touchmove",this._handleFallbackAutoScroll):C(document,"mousemove",this._handleFallbackAutoScroll)},dragOverCompleted:function(n){var t=n.originalEvent;!this.options.dragOverBubble&&!t.rootEl&&this._handleAutoScroll(t)},drop:function(){this.sortable.nativeDraggable?_(document,"dragover",this._handleAutoScroll):(_(document,"pointermove",this._handleFallbackAutoScroll),_(document,"touchmove",this._handleFallbackAutoScroll),_(document,"mousemove",this._handleFallbackAutoScroll)),ks(),Ha(),Gs()},nulling:function(){$a=cs=xa=is=Da=ns=ts=null,N.length=0},_handleFallbackAutoScroll:function(n){this._handleAutoScroll(n,!0)},_handleAutoScroll:function(n,t){var e=this,l=(n.touches?n.touches[0]:n).clientX,p=(n.touches?n.touches[0]:n).clientY,i=document.elementFromPoint(l,p);if($a=n,t||this.options.forceAutoScrollFallback||La||ia||_a){es(n,this.options,i,t);var c=ha(i,!0);is&&(!Da||l!==ns||p!==ts)&&(Da&&ks(),Da=setInterval(function(){var d=ha(document.elementFromPoint(l,p),!0);d!==c&&(c=d,Ha()),es(n,e.options,d,t)},10),ns=l,ts=p)}else{if(!this.options.bubbleScroll||ha(i,!0)===ta()){Ha();return}es(n,this.options,ha(i,!1),!1)}}},ca(s,{pluginName:"scroll",initializeByDefault:!0})}function Ha(){N.forEach(function(s){clearInterval(s.pid)}),N=[]}function ks(){clearInterval(Da)}var es=As(function(s,a,n,t){if(a.scroll){var e=(s.touches?s.touches[0]:s).clientX,l=(s.touches?s.touches[0]:s).clientY,p=a.scrollSensitivity,i=a.scrollSpeed,c=ta(),d=!1,u;cs!==n&&(cs=n,Ha(),xa=a.scroll,u=a.scrollFn,xa===!0&&(xa=ha(n,!0)));var o=0,b=xa;do{var m=b,v=F(m),h=v.top,E=v.bottom,S=v.left,f=v.right,M=v.width,P=v.height,W=void 0,O=void 0,Z=m.scrollWidth,aa=m.scrollHeight,X=g(m),da=m.scrollLeft,J=m.scrollTop;m===c?(W=M<Z&&(X.overflowX==="auto"||X.overflowX==="scroll"||X.overflowX==="visible"),O=P<aa&&(X.overflowY==="auto"||X.overflowY==="scroll"||X.overflowY==="visible")):(W=M<Z&&(X.overflowX==="auto"||X.overflowX==="scroll"),O=P<aa&&(X.overflowY==="auto"||X.overflowY==="scroll"));var D=W&&(Math.abs(f-e)<=p&&da+M<Z)-(Math.abs(S-e)<=p&&!!da),k=O&&(Math.abs(E-l)<=p&&J+P<aa)-(Math.abs(h-l)<=p&&!!J);if(!N[o])for(var q=0;q<=o;q++)N[q]||(N[q]={});(N[o].vx!=D||N[o].vy!=k||N[o].el!==m)&&(N[o].el=m,N[o].vx=D,N[o].vy=k,clearInterval(N[o].pid),(D!=0||k!=0)&&(d=!0,N[o].pid=setInterval((function(){t&&this.layer===0&&y.active._onTouchMove($a);var j=N[this.layer].vy?N[this.layer].vy*i:0,T=N[this.layer].vx?N[this.layer].vx*i:0;typeof u=="function"&&u.call(y.dragged.parentNode[V],T,j,s,$a,N[this.layer].el)!=="continue"||Ls(N[this.layer].el,T,j)}).bind({layer:o}),24))),o++}while(a.bubbleScroll&&b!==c&&(b=ha(b,!1)));is=d}},30),Bs=function(a){var n=a.originalEvent,t=a.putSortable,e=a.dragEl,l=a.activeSortable,p=a.dispatchSortableEvent,i=a.hideGhostForTarget,c=a.unhideGhostForTarget;if(n){var d=t||l;i();var u=n.changedTouches&&n.changedTouches.length?n.changedTouches[0]:n,o=document.elementFromPoint(u.clientX,u.clientY);c(),d&&!d.el.contains(o)&&(p("spill"),this.onSpill({dragEl:e,putSortable:t}))}};function os(){}os.prototype={startIndex:null,dragStart:function(a){var n=a.oldDraggableIndex;this.startIndex=n},onSpill:function(a){var n=a.dragEl,t=a.putSortable;this.sortable.captureAnimationState(),t&&t.captureAnimationState();var e=ka(this.sortable.el,this.startIndex,this.options);e?this.sortable.el.insertBefore(n,e):this.sortable.el.appendChild(n),this.sortable.animateAll(),t&&t.animateAll()},drop:Bs};ca(os,{pluginName:"revertOnSpill"});function rs(){}rs.prototype={onSpill:function(a){var n=a.dragEl,t=a.putSortable,e=t||this.sortable;e.captureAnimationState(),n.parentNode&&n.parentNode.removeChild(n),e.animateAll()},drop:Bs};ca(rs,{pluginName:"removeOnSpill"});y.mount(new rn);y.mount(rs,os);window.Sortable=y;document.addEventListener("DOMContentLoaded",()=>{document.querySelectorAll(".sidebar-toggle[aria-controls]").forEach(s=>{const a=document.getElementById(s.getAttribute("aria-controls"));a&&s.addEventListener("click",()=>{const n=!a.classList.contains("open");a.classList.toggle("open",n),s.classList.toggle("active",n||a.querySelector(".active")!==null),s.setAttribute("aria-expanded",String(n))})})});(()=>{const s=document.getElementById("aurora-admin-confirm");if(!s||window.auroraAdminConfirm)return;document.body.append(s);const a=s.querySelector("[data-confirm-message]"),n=s.querySelector("[data-confirm-accept]");let t=null;s.addEventListener("close",()=>{const l=t;t=null,l&&l(s.returnValue==="confirm")}),s.addEventListener("cancel",l=>{l.preventDefault(),s.close("cancel")}),window.auroraAdminConfirm=(l,{danger:p=!1}={})=>t||s.open||typeof s.showModal!="function"?Promise.resolve(!1):(a.textContent=l,n.textContent=p?s.dataset.deleteLabel:s.dataset.confirmLabel,n.classList.toggle("btn-primary",!p),n.classList.toggle("aurora-admin-confirm-danger",p),s.returnValue="cancel",new Promise(i=>{t=i;try{s.showModal()}catch{t=null,i(!1)}}));const e=new WeakSet;for(const l of document.querySelectorAll("form[data-aurora-confirm-delete]"))l.addEventListener("submit",async p=>{if(p.preventDefault(),!e.has(l)&&await window.auroraAdminConfirm(l.dataset.confirm,{danger:!0})&&!(e.has(l)||!l.reportValidity())){e.add(l);for(const i of l.querySelectorAll('button[type="submit"]'))i.disabled=!0;HTMLFormElement.prototype.submit.call(l)}});window.addEventListener("pageshow",l=>{if(l.persisted){for(const p of document.querySelectorAll("form[data-aurora-confirm-delete]"))if(e.has(p)){e.delete(p);for(const i of p.querySelectorAll('button[type="submit"]'))i.disabled=!1}}})})();function hn(){const s=document.getElementById("badge-category");if(!s)return;const a=document.querySelectorAll(".condition-field");function n(){var e;const t=(e=s.selectedOptions[0])==null?void 0:e.dataset.key;a.forEach(l=>{const p=l.dataset.category===t;l.classList.toggle("d-none",!p),l.querySelectorAll("input, select").forEach(i=>{i.disabled=!p,i.required=p})})}s.addEventListener("change",n),n()}function un(){const s=document.getElementById("bonus-context"),a=document.getElementById("streak-days-wrap"),n=document.getElementById("streak-days");if(!s||!a)return;const t=()=>{var p;const e=s.options[s.selectedIndex],l=((p=e==null?void 0:e.dataset)==null?void 0:p.key)==="streak";a.hidden=!l,n&&(n.required=l)};s.addEventListener("change",t),t()}function vn(){const s=document.getElementById("colorPicker"),a=document.getElementById("colorHex");!s||!a||(s.addEventListener("input",n=>{a.value=n.target.value.toLowerCase()}),a.addEventListener("input",n=>{const t=n.target.value.trim();/^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(t)&&(s.value=t)}))}function Es(){hn(),un(),vn()}document.readyState==="loading"?document.addEventListener("DOMContentLoaded",Es,{once:!0}):Es();(()=>{if(window.auroraIconDropdownBound)return;window.auroraIconDropdownBound=!0;const s=a=>{const n=a.querySelector("[data-icon-search]").value.trim().toLowerCase();let t=0;a.querySelectorAll("[data-icon-choice]").forEach(e=>{const l=e.dataset.iconChoice,p=!n||l.includes(n)||l.replaceAll("-"," ").includes(n);e.hidden=!p,p&&t++}),a.querySelector("[data-icon-empty]").hidden=t!==0};document.addEventListener("click",a=>{if(!(a.target instanceof Element))return;document.querySelectorAll("[data-icon-dropdown][open]").forEach(l=>{l.contains(a.target)||(l.open=!1)});const n=a.target.closest("[data-icon-choice]");if(!n)return;const t=n.closest("[data-icon-dropdown]");if(!t)return;const e=t.querySelector("[data-icon-value]");e.value=n.dataset.iconChoice,t.querySelector("[data-icon-preview]").replaceChildren(n.querySelector("svg").cloneNode(!0)),t.querySelectorAll("[data-icon-choice]").forEach(l=>{l.setAttribute("aria-pressed",String(l===n))}),e.dispatchEvent(new Event("change",{bubbles:!0})),t.querySelector("[data-icon-search]").value="",s(t),t.open=!1,t.querySelector("summary").focus()}),document.addEventListener("input",a=>{a.target.matches("[data-icon-search]")&&s(a.target.closest("[data-icon-dropdown]"))}),document.addEventListener("keydown",a=>{const n=a.target.closest("[data-icon-dropdown]");n&&(a.key==="Escape"&&(n.open=!1,n.querySelector("summary").focus(),a.preventDefault()),a.key==="Enter"&&a.target.matches("[data-icon-search]")&&a.preventDefault())})})();function bn(){var s;(s=window.bootstrap)!=null&&s.Tooltip&&document.querySelectorAll("[data-language-delete-info], [data-badge-delete-info], [data-mascot-delete-info], [data-level-delete-info], [data-admin-stats-info]").forEach(a=>{const n=window.bootstrap.Tooltip.getOrCreateInstance(a,{container:"body",trigger:"hover focus"});a.hasAttribute("data-admin-stats-info")&&a.addEventListener("keydown",t=>{t.key==="Escape"&&n.hide()})})}function mn(){window.Sortable&&document.querySelectorAll("[data-lookup-sortable]").forEach(s=>{new window.Sortable(s,{animation:150,handle:".drag-handle",onEnd:()=>{const a=Array.from(s.querySelectorAll("tr")).map((n,t)=>({id:n.dataset.id,order:t+1}));fetch(s.dataset.reorderUrl,{method:"POST",headers:{"Content-Type":"application/json","X-CSRF-TOKEN":s.dataset.csrf},body:JSON.stringify({order:a})})}})})}document.addEventListener("change",s=>{var n;const a=s.target;a.matches("select[data-admin-auto-submit]")&&((n=a.form)==null||n.requestSubmit()),a.matches('input[type="file"][data-admin-upload-submit]')&&a.files.length&&a.form&&HTMLFormElement.prototype.submit.call(a.form)});function Ss(){bn(),mn()}document.readyState==="loading"?document.addEventListener("DOMContentLoaded",Ss,{once:!0}):Ss();(()=>{const s=document.getElementById("translation-bulk-form");if(!s)return;const a=document.getElementById("translation-select-all"),n=[...document.querySelectorAll("[data-translation-select]")],t=document.getElementById("translation-bulk-actions"),e=document.getElementById("translation-bulk-count"),l=t.querySelector("button"),p=()=>{const c=n.filter(d=>d.checked).length;return a.checked=c===n.length&&c>0,a.indeterminate=c>0&&c<n.length,t.hidden=c===0,l.disabled=c===0,e.textContent=s.dataset.countLabel.replace(":count",String(c)),c};a.addEventListener("change",()=>{n.forEach(c=>c.checked=a.checked),p()}),n.forEach(c=>c.addEventListener("change",p));let i=!1;s.addEventListener("submit",async c=>{c.preventDefault();const d=p();if(!d||i)return;const u=n.filter(o=>o.checked).map(o=>o.value);await window.auroraAdminConfirm(s.dataset.confirm.replace(":count",String(d)),{danger:!0})&&(i||(i=!0,s.elements.selected_json.value=JSON.stringify(u),l.disabled=!0,HTMLFormElement.prototype.submit.call(s)))}),window.addEventListener("pageshow",()=>{i=!1,p()}),p()})();(()=>{const s=document.querySelector("[data-badge-bulk]");if(!s)return;const a=[...document.querySelectorAll("[data-item-check]")],n=document.querySelector("[data-select-page]"),t=s.querySelector("[data-selected-count]"),e=s.querySelector("[data-selection-scope]"),l=s.querySelector("[data-bulk-action]"),p=s.querySelector("[data-bulk-submit]"),i=s.querySelector("[data-clear-selection]"),c=s.querySelector("[data-select-filtered]"),d=s.querySelector("[data-bulk-blocked]");let u=!1,o=!1;const b=()=>{const v=e.value==="filtered",h=v?Number(s.dataset.total):a.filter(f=>f.checked).length;s.classList.toggle("d-none",h===0),s.classList.toggle("d-flex",h>0),t.textContent=String(h),h===0&&(l.value="");for(const f of a)f.disabled=v;n.checked=v||h>0&&h===a.length,n.indeterminate=!v&&h>0&&h<a.length,n.disabled=!a.length,c&&(c.setAttribute("aria-pressed",String(v)),c.disabled=v);const E=v?Number(s.dataset.protectedCount)>0:a.some(f=>f.checked&&f.dataset.cannotDelete==="true"),S=h>0&&l.value==="delete"&&E;d.hidden=!S,p.disabled=u||o||!h||!l.value||S,i.disabled=!h};a.forEach(v=>v.addEventListener("change",b)),n.addEventListener("change",()=>{e.value="page",a.forEach(v=>{v.checked=n.checked}),b()}),c==null||c.addEventListener("click",()=>{e.value="filtered",a.forEach(v=>{v.checked=!0}),b()}),i.addEventListener("click",()=>{e.value="page",a.forEach(v=>{v.checked=!1}),b(),n.focus()}),l.addEventListener("change",b);const m=()=>JSON.stringify([e.value,l.value,a.filter(v=>v.checked).map(v=>v.value)]);s.addEventListener("submit",async v=>{if(v.preventDefault(),b(),p.disabled)return;const h=m(),E=l.value,S={delete:s.dataset.deleteConfirm,draft:s.dataset.draftConfirm,publish:s.dataset.publishConfirm}[E];o=!0,b();let f=!1;try{f=await window.auroraAdminConfirm(S,{danger:E==="delete"})}finally{o=!1,b()}!f||m()!==h||p.disabled||!s.reportValidity()||(u=!0,b(),HTMLFormElement.prototype.submit.call(s))}),window.addEventListener("pageshow",()=>{u=!1,o=!1,b()}),b()})();(()=>{const s=document.querySelector("[data-mascot-bulk]");if(!s)return;const a=[...document.querySelectorAll("[data-item-check]:not(:disabled)")],n=document.querySelector("[data-select-page]"),t=s.querySelector("[data-selected-count]"),e=s.querySelector("[data-bulk-action]"),l=s.querySelector("[data-bulk-price]"),p=l.querySelector("input"),i=s.querySelector("[data-bulk-compatibility]"),c=i.querySelector("select"),d=s.querySelector("[data-bulk-submit]"),u=s.querySelector("[data-clear-selection]"),o=()=>{const m=a.filter(h=>h.checked).length;t.textContent=String(m),s.classList.toggle("d-none",m===0),s.classList.toggle("d-flex",m>0),m===0&&(e.value="",p.value="",c.value=""),n.checked=m>0&&m===a.length,n.indeterminate=m>0&&m<a.length,n.disabled=!a.length,e.disabled=m===0,l.hidden=e.value!=="price",p.disabled=l.hidden,p.required=!l.hidden,i.hidden=e.value!=="compatibility",c.disabled=i.hidden,c.required=!i.hidden;const v=e.value==="delete"&&a.some(h=>h.checked&&h.dataset.cannotDelete==="true");d.disabled=m===0||!e.value||v||!l.hidden&&!p.checkValidity()||!i.hidden&&!c.checkValidity(),s.querySelector("[data-bulk-blocked]").hidden=!v,u.disabled=m===0};for(const m of a)m.addEventListener("change",o);n.addEventListener("change",()=>{for(const m of a)m.checked=n.checked;o()}),u.addEventListener("click",()=>{for(const m of a)m.checked=!1;o(),n.focus()}),e.addEventListener("change",o),p.addEventListener("input",o),c.addEventListener("change",o);let b=!1;s.addEventListener("submit",async m=>{if(o(),b||d.disabled){m.preventDefault();return}const v=e.value,h={delete:s.dataset.deleteConfirm,draft:s.dataset.draftConfirm,price:s.dataset.priceConfirm}[v];if(!h){b=!0;return}m.preventDefault();const E=a.filter(f=>f.checked).map(f=>f.value).join(","),S=p.value;await window.auroraAdminConfirm(h,{danger:v==="delete"})&&(o(),!(b||d.disabled||e.value!==v||E!==a.filter(f=>f.checked).map(f=>f.value).join(",")||S!==p.value||!s.reportValidity())&&(b=!0,d.disabled=!0,HTMLFormElement.prototype.submit.call(s)))}),window.addEventListener("pageshow",()=>{b=!1,o()}),o()})();(()=>{const s=document.querySelector("[data-mascot-admin]");if(!s)return;let a=JSON.parse(s.dataset.catalog);const n=JSON.parse(s.dataset.current),t=JSON.parse(s.dataset.fixed);let e=JSON.parse(s.dataset.defaults);const l=JSON.parse(s.dataset.simulatorCharacters),p=[...s.querySelectorAll("[data-simulate-character]")],i=s.dataset.originalSlot,c=s.querySelector("#mascot-slot"),d=s.querySelector("[data-use-upload]"),u=s.querySelector("[data-preview-error]"),o=s.querySelector("[data-mascot-submit]"),b=[...s.querySelectorAll("[data-upload-layer]")],m=[...s.querySelectorAll("[data-simulate]")],v=s.querySelector("[data-simulate-mode]"),h=s.querySelector("[data-hair-preview-color]"),E=JSON.parse(s.dataset.currentHairColors),S=JSON.parse(s.dataset.hairColorLabels),f=new Map,M=new Map,P=new Set,W=new Map,O=()=>{var Ea,Pa;const D=p.length?{}:{...t},k=s.querySelector("#hair-base-color").value,q={};if(c.value==="hair")for(const x of Object.keys(S)){if(x===k)continue;const sa=f.get(`hair-color-${x}-back`),hs=f.get(`hair-color-${x}-front`);sa&&hs?q[x]={"hair-back":sa,"hair-front":hs}:E[x]&&(q[x]=E[x])}const j=h.value;h.replaceChildren(new Option(S[k],k));for(const x of Object.keys(q))h.add(new Option(S[x],x));h.value=Object.hasOwn(q,j)?j:k;const T=b.some(x=>!x.disabled&&f.has(x.name)),B=d.checked&&(T||c.value===i&&Object.keys(n).length),Y=B&&c.value==="outfit"?"full":B&&["top","bottom"].includes(c.value)?"separate":v.value==="full"&&Object.keys(a.outfit||{}).length?"full":"separate";v.value=Y;for(const x of s.querySelectorAll("[data-simulate-group]")){const sa=x.dataset.simulateGroup;x.hidden=sa==="outfit"?Y!=="full":["top","bottom"].includes(sa)&&Y==="full"}for(const x of m)Object.assign(D,((Pa=(Ea=a[x.dataset.simulate])==null?void 0:Ea[x.value])==null?void 0:Pa.layers)||{});if(d.checked){c.value===i&&Object.assign(D,n);for(const x of b)!x.disabled&&f.has(x.name)&&!x.name.startsWith("hair-color-")&&(D[x.name]=f.get(x.name));c.value==="hair"&&q[h.value]&&Object.assign(D,q[h.value])}Y==="full"?(delete D.top,delete D.bottom):delete D.outfit;for(const x of s.querySelectorAll("[data-preview-layer]")){const sa=D[x.dataset.previewLayer];x.hidden=!sa,sa&&x.getAttribute("src")!==sa&&(x.src=sa)}const la=b.some(x=>!x.disabled&&P.has(x.name)),qa=b.some(x=>!x.disabled&&M.has(x.name));u.hidden=!la,u.textContent=la?s.dataset.error:"",o.disabled=la||qa},Z=s.querySelector("#hair-base-color"),aa=s.querySelector("[data-hair-variants]"),X=()=>{aa.hidden=c.value!=="hair",Z.disabled=aa.hidden;for(const D of aa.querySelectorAll("[data-hair-variant]")){D.hidden=aa.hidden||D.dataset.hairVariant===Z.value;for(const k of D.querySelectorAll("input"))k.disabled=D.hidden}};Z.addEventListener("change",()=>{X(),O()}),h.addEventListener("change",()=>{d.checked=!0,O()});const da=()=>{X();const D=s.querySelector("#mascot-price");D.readOnly=D.dataset.priceDefault==="true"||c.value==="body",c.value==="body"&&(D.value="0");for(const k of s.querySelectorAll("[data-upload-slot]"))k.hidden=k.dataset.uploadSlot!==c.value,k.querySelector("input").disabled=k.hidden||s.dataset.noneLocked==="true";O()};for(const D of b)D.addEventListener("change",()=>{const k=D.name,q=(W.get(k)||0)+1;W.set(k,q),f.has(k)&&URL.revokeObjectURL(f.get(k)),f.delete(k),P.delete(k),M.delete(k);const j=D.files[0];if(!j){O();return}if(j.type!=="image/png"||j.size>5*1024*1024){P.add(k),O();return}const T=URL.createObjectURL(j),B=new Image;M.set(k,q);const Y=la=>{if(W.get(k)!==q){URL.revokeObjectURL(T);return}M.delete(k),la?(f.set(k,T),d.checked=!0):(URL.revokeObjectURL(T),P.add(k)),O()};B.onload=()=>Y(B.naturalWidth===1254&&B.naturalHeight===1254),B.onerror=()=>Y(!1),B.src=T,O()});for(const D of m)D.addEventListener("change",O);v.addEventListener("change",()=>{d.checked=!1,O()}),d.addEventListener("change",O),c.addEventListener("change",da);const J=()=>{var j;const D=((j=p.find(T=>T.checked))==null?void 0:j.value)||"female",k=l[D];if(!k)return;a=k.catalog,e=k.defaults;for(const T of m){const B=T.dataset.simulate,Y=a[B]||{};T.replaceChildren();for(const[la,qa]of Object.entries(Y))T.add(new Option(qa.label,la));T.disabled=T.options.length===0,Object.hasOwn(Y,e[B]??"")&&(T.value=e[B])}const q=[...v.options].find(T=>T.value==="full");q&&(q.disabled=!Object.keys(a.outfit||{}).length),v.value="separate"};for(const D of p)D.addEventListener("change",()=>{J(),O()});s.querySelector("[data-preview-reset]").addEventListener("click",()=>{J(),d.checked=!1,O()}),window.addEventListener("pagehide",()=>{for(const D of f.values())URL.revokeObjectURL(D)}),J(),da()})();(()=>{const s=document.getElementById("admin-active-assessment");if(!s)return;s.addEventListener("change",()=>{const t=new URL(window.location.href);t.searchParams.set("assessment",s.value),t.hash="admin-preferences-title",window.location.assign(t)});const a=document.getElementById("admin-priority-mode"),n=document.getElementById("admin-priority-areas");!a||!n||a.addEventListener("change",()=>{n.hidden=n.disabled=a.value!=="custom"})})();const fn=`
        <div class="aas-page">
            <div class="aas-heading">
                <div class="aas-copy">
                    <span class="aps-shape aas-title"></span>
                                    </div>
                <span class="aps-shape aas-button"></span>            </div>
                                                <div class="aas-filters">
                                                    <div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>
                                                    <div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>
                                                <span class="aps-shape aas-button"></span>
                    </div>
                                                    <section class="admin-panel aas-table-panel">
                                                <div class="aas-table-scroll">
                            <table class="table align-middle mb-0 aas-table" role="presentation">
                                <thead><tr><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td></tr></thead>
                                <tbody>
                                                                            <tr>
                                            <td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td>                                            <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                        </tr>
                                                                            <tr>
                                            <td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td>                                            <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                        </tr>
                                                                            <tr>
                                            <td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td>                                            <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                        </tr>
                                                                            <tr>
                                            <td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td>                                            <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                        </tr>
                                                                            <tr>
                                            <td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td>                                            <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                        </tr>
                                                                            <tr>
                                            <td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td>                                            <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                        </tr>
                                                                            <tr>
                                            <td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td>                                            <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                        </tr>
                                                                            <tr>
                                            <td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td>                                            <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                        </tr>
                                                                            <tr>
                                            <td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td>                                            <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                        </tr>
                                                                    </tbody>
                            </table>
                        </div>
                    </section>
                                <div class="aas-pagination"><span class="aps-shape aas-button"></span><div class="aas-cell-actions"><span class="aps-shape aas-page-button"></span><span class="aps-shape aas-page-button"></span><span class="aps-shape aas-page-button"></span><span class="aps-shape aas-page-button"></span></div></div>
                    </div>
    `,gn=`
        <div class="aas-page">
            <div class="aas-heading">
                <div class="aas-copy">
                    <span class="aps-shape aas-title"></span>
                                    </div>
                <span class="aps-shape aas-button"></span>            </div>
                                                                <section class="admin-panel aas-table-panel">
                        <div class="aas-panel-heading"><span class="aps-shape aas-label"></span><span class="aps-shape aas-button"></span></div>                        <div class="aas-table-scroll">
                            <table class="table align-middle mb-0 aas-table" role="presentation">
                                <thead><tr><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td></tr></thead>
                                <tbody>
                                                                            <tr>
                                            <td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td>                                            <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                        </tr>
                                                                            <tr>
                                            <td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td>                                            <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                        </tr>
                                                                            <tr>
                                            <td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td>                                            <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                        </tr>
                                                                            <tr>
                                            <td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td>                                            <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                        </tr>
                                                                    </tbody>
                            </table>
                        </div>
                    </section>
                                    <section class="admin-panel aas-table-panel">
                        <div class="aas-panel-heading"><span class="aps-shape aas-label"></span><span class="aps-shape aas-button"></span></div>                        <div class="aas-table-scroll">
                            <table class="table align-middle mb-0 aas-table" role="presentation">
                                <thead><tr><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td></tr></thead>
                                <tbody>
                                                                            <tr>
                                            <td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td>                                            <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                        </tr>
                                                                            <tr>
                                            <td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td>                                            <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                        </tr>
                                                                            <tr>
                                            <td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td>                                            <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                        </tr>
                                                                            <tr>
                                            <td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td>                                            <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                        </tr>
                                                                    </tbody>
                            </table>
                        </div>
                    </section>
                                <div class="aas-pagination"><span class="aps-shape aas-button"></span><div class="aas-cell-actions"><span class="aps-shape aas-page-button"></span><span class="aps-shape aas-page-button"></span><span class="aps-shape aas-page-button"></span><span class="aps-shape aas-page-button"></span></div></div>
                    </div>
    `,yn=`
        <div class="aas-page">
            <div class="aas-heading">
                <div class="aas-copy">
                    <span class="aps-shape aas-title"></span>
                                    </div>
                            </div>
                            <section class="admin-panel aas-fields aas-form-panel">
                    <div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>                    <div class="aas-form-actions"><span class="aps-shape aas-button"></span><span class="aps-shape aas-button"></span></div>
                </section>
                    </div>
    `,wn=`
        <div class="aas-page">
            <div class="aas-heading">
                <div class="aas-copy">
                    <span class="aps-shape aas-title"></span>
                                            <span class="aps-shape aas-subtitle"></span>
                                    </div>
                            </div>
                            <div class="admin-feature-stats aas-stats">
                    <div class="admin-feature-metrics">
                                                    <div class="admin-panel admin-feature-metric"><span class="aps-shape aas-label"></span><span class="aps-shape aas-value"></span></div>
                                                    <div class="admin-panel admin-feature-metric"><span class="aps-shape aas-label"></span><span class="aps-shape aas-value"></span></div>
                                                    <div class="admin-panel admin-feature-metric"><span class="aps-shape aas-label"></span><span class="aps-shape aas-value"></span></div>
                                                    <div class="admin-panel admin-feature-metric"><span class="aps-shape aas-label"></span><span class="aps-shape aas-value"></span></div>
                                            </div>
                                            <section class="admin-panel aas-chart-panel">
                            <span class="aps-shape aas-section-title"></span>
                            <div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div>                        </section>
                                        <div class="aas-pair">
                                                    <section class="admin-panel aas-chart-panel"><span class="aps-shape aas-section-title"></span>
                                <div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div>                            </section>
                                                    <section class="admin-panel aas-chart-panel"><span class="aps-shape aas-section-title"></span>
                                <div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div>                            </section>
                                                    <section class="admin-panel aas-chart-panel"><span class="aps-shape aas-section-title"></span>
                                <div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div>                            </section>
                                                    <section class="admin-panel aas-chart-panel"><span class="aps-shape aas-section-title"></span>
                                <div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div>                            </section>
                                            </div>
                </div>
                    </div>
    `,kn={table:fn,lookups:gn,form:yn,dashboard:wn,"game-dashboard":`
        <div class="aas-page">
            <div class="aas-heading">
                <div class="aas-copy">
                    <span class="aps-shape aas-title"></span>
                                            <span class="aps-shape aas-subtitle"></span>
                                    </div>
                            </div>
                            <div class="admin-feature-stats aas-stats">
                    <div class="admin-feature-metrics">
                                                    <div class="admin-panel admin-feature-metric"><span class="aps-shape aas-label"></span><span class="aps-shape aas-value"></span></div>
                                                    <div class="admin-panel admin-feature-metric"><span class="aps-shape aas-label"></span><span class="aps-shape aas-value"></span></div>
                                                    <div class="admin-panel admin-feature-metric"><span class="aps-shape aas-label"></span><span class="aps-shape aas-value"></span></div>
                                                    <div class="admin-panel admin-feature-metric"><span class="aps-shape aas-label"></span><span class="aps-shape aas-value"></span></div>
                                            </div>
                                        <div class="aas-pair">
                                                    <section class="admin-panel aas-chart-panel"><span class="aps-shape aas-section-title"></span>
                                <div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div>                            </section>
                                                    <section class="admin-panel aas-chart-panel"><span class="aps-shape aas-section-title"></span>
                                <div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div>                            </section>
                                                    <section class="admin-panel aas-chart-panel"><span class="aps-shape aas-section-title"></span>
                                <div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div>                            </section>
                                                    <section class="admin-panel aas-chart-panel"><span class="aps-shape aas-section-title"></span>
                                <div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div><div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div>                            </section>
                                            </div>
                </div>
                    </div>
    `,"mascot-editor":`
        <div class="aas-page">
            <div class="aas-heading">
                <div class="aas-copy">
                    <span class="aps-shape aas-title"></span>
                                            <span class="aps-shape aas-subtitle"></span>
                                    </div>
                            </div>
                            <div class="admin-mascot-editor">
                    <section class="admin-panel admin-mascot-preview aas-fields">
                        <div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>
                        <div class="admin-mascot-stage aas-mascot-stage"><span class="aps-shape aas-mascot-art"></span></div>
                        <div class="admin-mascot-fields-grid">
                            <div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>                        </div>
                    </section>
                    <section class="admin-panel aas-fields aas-form-panel">
                        <div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>                        <div class="aas-form-actions"><span class="aps-shape aas-button"></span></div>
                    </section>
                </div>
                    </div>
    `,"mascot-defaults":`
        <div class="aas-page">
            <div class="aas-heading">
                <div class="aas-copy">
                    <span class="aps-shape aas-title"></span>
                                            <span class="aps-shape aas-subtitle"></span>
                                    </div>
                            </div>
                            <div class="row g-3 align-items-stretch">
                                            <div class="col-12 col-xl-6 d-flex">
                            <section class="admin-panel aas-fields aas-form-panel w-100">
                                <span class="aps-shape aas-section-title"></span>
                                <div class="admin-mascot-fields-grid">
                                    <div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>                                </div>
                                <div class="aas-form-actions"><span class="aps-shape aas-button"></span></div>
                            </section>
                        </div>
                                            <div class="col-12 col-xl-6 d-flex">
                            <section class="admin-panel aas-fields aas-form-panel w-100">
                                <span class="aps-shape aas-section-title"></span>
                                <div class="admin-mascot-fields-grid">
                                    <div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>                                </div>
                                <div class="aas-form-actions"><span class="aps-shape aas-button"></span></div>
                            </section>
                        </div>
                                    </div>
                    </div>
    `,"game-levels":`
        <div class="aas-page aas-game-feature aas-game-feature--levels">
            <div class="aas-heading admin-create-heading"><span class="aps-shape aas-title"></span>
                                    <div class="aas-game-actions admin-create-actions">
                                                <span class="aps-shape aas-button"></span>
                    </div>
                            </div>
            <div class="admin-feature-stats aas-stats aas-game-stats ">
                <div class="admin-feature-metrics">
                                            <div class="admin-panel admin-feature-metric aas-game-metric">
                            <span class="aps-shape aas-label"></span>
                            <span class="aps-shape aas-value"></span>
                        </div>
                                            <div class="admin-panel admin-feature-metric aas-game-metric">
                            <span class="aps-shape aas-label"></span>
                            <span class="aps-shape aas-value"></span>
                        </div>
                                            <div class="admin-panel admin-feature-metric aas-game-metric">
                            <span class="aps-shape aas-label"></span>
                            <span class="aps-shape aas-value"></span>
                        </div>
                                    </div>
                                    <section class="admin-panel aas-chart-panel aas-game-level-chart">
                        <span class="aps-shape aas-section-title"></span>
                                                    <div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div>
                                                    <div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div>
                                            </section>
                            </div>
                        <section class="admin-panel aas-table-panel aas-game-list">
                <div class="aas-table-scroll">
                    <table class="table align-middle mb-0 aas-table" role="presentation">
                        <thead><tr><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td></tr></thead>
                        <tbody>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                    </tbody>
                    </table>
                </div>
            </section>
                    </div>
    `,"game-xp-rules":`
        <div class="aas-page aas-game-feature aas-game-feature--xp-rules">
            <div class="aas-heading admin-create-heading"><span class="aps-shape aas-title"></span>
                            </div>
            <div class="admin-feature-stats aas-stats aas-game-stats admin-feature-stats--xp">
                <div class="admin-feature-metrics">
                                            <div class="admin-panel admin-feature-metric aas-game-metric">
                            <span class="aps-shape aas-label"></span>
                            <span class="aps-shape aas-value"></span>
                        </div>
                                    </div>
                                    <div class="aas-game-full">
                                                    <section class="admin-panel aas-table-panel aas-game-stat-table">
                                <div class="aas-panel-heading"><span class="aps-shape aas-section-title"></span></div>
                                <div class="aas-table-scroll">
                                    <table class="table align-middle mb-0 aas-table" role="presentation">
                                        <thead><tr><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td></tr></thead>
                                        <tbody>
                                                                                            <tr><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td></tr>
                                                                                            <tr><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td></tr>
                                                                                            <tr><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td></tr>
                                                                                            <tr><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td></tr>
                                                                                            <tr><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td></tr>
                                                                                    </tbody>
                                    </table>
                                </div>
                            </section>
                                            </div>
                            </div>
                        <section class="admin-panel aas-table-panel aas-game-list">
                <div class="aas-table-scroll">
                    <table class="table align-middle mb-0 aas-table" role="presentation">
                        <thead><tr><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td></tr></thead>
                        <tbody>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                    </tbody>
                    </table>
                </div>
            </section>
                    </div>
    `,"game-coin-rewards":`
        <div class="aas-page aas-game-feature aas-game-feature--coin-rewards">
            <div class="aas-heading admin-create-heading"><span class="aps-shape aas-title"></span>
                            </div>
            <div class="admin-feature-stats aas-stats aas-game-stats ">
                <div class="admin-feature-metrics">
                                            <div class="admin-panel admin-feature-metric aas-game-metric">
                            <span class="aps-shape aas-label"></span>
                            <span class="aps-shape aas-value"></span>
                        </div>
                                            <div class="admin-panel admin-feature-metric aas-game-metric">
                            <span class="aps-shape aas-label"></span>
                            <span class="aps-shape aas-value"></span>
                        </div>
                                            <div class="admin-panel admin-feature-metric aas-game-metric">
                            <span class="aps-shape aas-label"></span>
                            <span class="aps-shape aas-value"></span>
                        </div>
                                    </div>
                                    <div class="aas-pair">
                                                    <section class="admin-panel aas-table-panel aas-game-stat-table">
                                <div class="aas-panel-heading"><span class="aps-shape aas-section-title"></span></div>
                                <div class="aas-table-scroll">
                                    <table class="table align-middle mb-0 aas-table" role="presentation">
                                        <thead><tr><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td></tr></thead>
                                        <tbody>
                                                                                            <tr><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td></tr>
                                                                                            <tr><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td></tr>
                                                                                            <tr><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td></tr>
                                                                                    </tbody>
                                    </table>
                                </div>
                            </section>
                                                    <section class="admin-panel aas-table-panel aas-game-stat-table">
                                <div class="aas-panel-heading"><span class="aps-shape aas-section-title"></span></div>
                                <div class="aas-table-scroll">
                                    <table class="table align-middle mb-0 aas-table" role="presentation">
                                        <thead><tr><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td></tr></thead>
                                        <tbody>
                                                                                            <tr><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td></tr>
                                                                                            <tr><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td></tr>
                                                                                            <tr><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td></tr>
                                                                                            <tr><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td></tr>
                                                                                            <tr><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td></tr>
                                                                                            <tr><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td></tr>
                                                                                    </tbody>
                                    </table>
                                </div>
                            </section>
                                            </div>
                            </div>
                        <section class="admin-panel aas-table-panel aas-game-list">
                <div class="aas-table-scroll">
                    <table class="table align-middle mb-0 aas-table" role="presentation">
                        <thead><tr><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td></tr></thead>
                        <tbody>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                    </tbody>
                    </table>
                </div>
            </section>
                    </div>
    `,"game-mascot-items":`
        <div class="aas-page aas-game-feature aas-game-feature--mascot-items">
            <div class="aas-heading admin-create-heading"><span class="aps-shape aas-title"></span>
                                    <div class="aas-game-actions admin-create-actions">
                        <span class="aps-shape aas-button aas-game-default-button"></span>                        <span class="aps-shape aas-button"></span>
                    </div>
                            </div>
            <div class="admin-feature-stats aas-stats aas-game-stats ">
                <div class="admin-feature-metrics">
                                            <div class="admin-panel admin-feature-metric aas-game-metric">
                            <span class="aps-shape aas-label"></span>
                            <span class="aps-shape aas-value"></span>
                        </div>
                                            <div class="admin-panel admin-feature-metric aas-game-metric">
                            <span class="aps-shape aas-label"></span>
                            <span class="aps-shape aas-value"></span>
                        </div>
                                            <div class="admin-panel admin-feature-metric aas-game-metric">
                            <span class="aps-shape aas-label"></span>
                            <span class="aps-shape aas-value"></span>
                        </div>
                                            <div class="admin-panel admin-feature-metric aas-game-metric">
                            <span class="aps-shape aas-label"></span>
                            <span class="aps-shape aas-value"></span>
                        </div>
                                            <div class="admin-panel admin-feature-metric aas-game-metric">
                            <span class="aps-shape aas-label"></span>
                            <span class="aps-shape aas-value"></span>
                        </div>
                                    </div>
                                    <div class="aas-game-full">
                                                    <section class="admin-panel aas-table-panel aas-game-stat-table">
                                <div class="aas-panel-heading"><span class="aps-shape aas-section-title"></span></div>
                                <div class="aas-table-scroll">
                                    <table class="table align-middle mb-0 aas-table" role="presentation">
                                        <thead><tr><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td></tr></thead>
                                        <tbody>
                                                                                            <tr><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td></tr>
                                                                                            <tr><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td></tr>
                                                                                            <tr><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td></tr>
                                                                                            <tr><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td></tr>
                                                                                            <tr><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td></tr>
                                                                                            <tr><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td><td><span class="aps-shape aas-cell"></span></td></tr>
                                                                                    </tbody>
                                    </table>
                                </div>
                            </section>
                                            </div>
                            </div>
                            <div class="aas-game-filters">
                    <div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>                    <span class="aps-shape aas-button"></span><span class="aps-shape aas-button"></span>
                </div>
                        <section class="admin-panel aas-table-panel aas-game-list">
                <div class="aas-table-scroll">
                    <table class="table align-middle mb-0 aas-table" role="presentation">
                        <thead><tr><td><span class="aps-shape aas-game-checkbox"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td></tr></thead>
                        <tbody>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-game-checkbox"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <div class="aas-game-item"><span class="aps-shape aas-game-badge-icon"></span><span class="aps-shape aas-cell"></span></div>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-game-checkbox"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <div class="aas-game-item"><span class="aps-shape aas-game-badge-icon"></span><span class="aps-shape aas-cell"></span></div>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-game-checkbox"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <div class="aas-game-item"><span class="aps-shape aas-game-badge-icon"></span><span class="aps-shape aas-cell"></span></div>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-game-checkbox"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <div class="aas-game-item"><span class="aps-shape aas-game-badge-icon"></span><span class="aps-shape aas-cell"></span></div>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-game-checkbox"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <div class="aas-game-item"><span class="aps-shape aas-game-badge-icon"></span><span class="aps-shape aas-cell"></span></div>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-game-checkbox"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <div class="aas-game-item"><span class="aps-shape aas-game-badge-icon"></span><span class="aps-shape aas-cell"></span></div>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                    </tbody>
                    </table>
                </div>
            </section>
                            <div class="aas-pagination"><span class="aps-shape aas-button"></span><div class="aas-cell-actions"><span class="aps-shape aas-page-button"></span><span class="aps-shape aas-page-button"></span><span class="aps-shape aas-page-button"></span><span class="aps-shape aas-page-button"></span></div></div>
                    </div>
    `,"game-bonuses":`
        <div class="aas-page aas-game-feature aas-game-feature--bonuses">
            <div class="aas-heading admin-create-heading"><span class="aps-shape aas-title"></span>
                                    <div class="aas-game-actions admin-create-actions">
                                                <span class="aps-shape aas-button"></span>
                    </div>
                            </div>
            <div class="admin-feature-stats aas-stats aas-game-stats ">
                <div class="admin-feature-metrics">
                                            <div class="admin-panel admin-feature-metric aas-game-metric">
                            <span class="aps-shape aas-label"></span>
                            <span class="aps-shape aas-value"></span>
                        </div>
                                            <div class="admin-panel admin-feature-metric aas-game-metric">
                            <span class="aps-shape aas-label"></span>
                            <span class="aps-shape aas-value"></span>
                        </div>
                                            <div class="admin-panel admin-feature-metric aas-game-metric">
                            <span class="aps-shape aas-label"></span>
                            <span class="aps-shape aas-value"></span>
                        </div>
                                    </div>
                            </div>
                        <section class="admin-panel aas-table-panel aas-game-list">
                <div class="aas-table-scroll">
                    <table class="table align-middle mb-0 aas-table" role="presentation">
                        <thead><tr><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td></tr></thead>
                        <tbody>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                    </tbody>
                    </table>
                </div>
            </section>
                    </div>
    `,"game-badges":`
        <div class="aas-page aas-game-feature aas-game-feature--badges">
            <div class="aas-heading admin-create-heading"><span class="aps-shape aas-title"></span>
                                    <div class="aas-game-actions admin-create-actions">
                                                <span class="aps-shape aas-button"></span>
                    </div>
                            </div>
            <div class="admin-feature-stats aas-stats aas-game-stats ">
                <div class="admin-feature-metrics">
                                            <div class="admin-panel admin-feature-metric aas-game-metric">
                            <span class="aps-shape aas-label"></span>
                            <span class="aps-shape aas-value"></span>
                        </div>
                                            <div class="admin-panel admin-feature-metric aas-game-metric">
                            <span class="aps-shape aas-label"></span>
                            <span class="aps-shape aas-value"></span>
                        </div>
                                            <div class="admin-panel admin-feature-metric aas-game-metric">
                            <span class="aps-shape aas-label"></span>
                            <span class="aps-shape aas-value"></span>
                        </div>
                                            <div class="admin-panel admin-feature-metric aas-game-metric">
                            <span class="aps-shape aas-label"></span>
                            <span class="aps-shape aas-value"></span>
                        </div>
                                    </div>
                                    <section class="admin-panel aas-chart-panel aas-game-badge-chart">
                        <span class="aps-shape aas-section-title"></span>
                        <div class="aas-game-ranking">
                                                            <div class="aas-game-rank"><span class="aps-shape aas-game-badge-icon"></span><div class="aas-game-rank-copy"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span></div><span class="aps-shape aas-number"></span></div>
                                                            <div class="aas-game-rank"><span class="aps-shape aas-game-badge-icon"></span><div class="aas-game-rank-copy"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span></div><span class="aps-shape aas-number"></span></div>
                                                            <div class="aas-game-rank"><span class="aps-shape aas-game-badge-icon"></span><div class="aas-game-rank-copy"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span></div><span class="aps-shape aas-number"></span></div>
                                                            <div class="aas-game-rank"><span class="aps-shape aas-game-badge-icon"></span><div class="aas-game-rank-copy"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span></div><span class="aps-shape aas-number"></span></div>
                                                            <div class="aas-game-rank"><span class="aps-shape aas-game-badge-icon"></span><div class="aas-game-rank-copy"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span></div><span class="aps-shape aas-number"></span></div>
                                                            <div class="aas-game-rank"><span class="aps-shape aas-game-badge-icon"></span><div class="aas-game-rank-copy"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span></div><span class="aps-shape aas-number"></span></div>
                                                    </div>
                    </section>
                            </div>
                            <div class="aas-game-filters">
                    <div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div><div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>                    <span class="aps-shape aas-button"></span><span class="aps-shape aas-button"></span>
                </div>
                        <section class="admin-panel aas-table-panel aas-game-list">
                <div class="aas-table-scroll">
                    <table class="table align-middle mb-0 aas-table" role="presentation">
                        <thead><tr><td><span class="aps-shape aas-game-checkbox"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td><td><span class="aps-shape aas-label"></span></td></tr></thead>
                        <tbody>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-game-checkbox"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-game-badge-icon"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-game-checkbox"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-game-badge-icon"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-game-checkbox"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-game-badge-icon"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-game-checkbox"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-game-badge-icon"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-game-checkbox"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-game-badge-icon"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                            <tr>
                                                                            <td>
                                                                                            <span class="aps-shape aas-game-checkbox"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-game-badge-icon"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                            <td>
                                                                                            <span class="aps-shape aas-cell"></span>
                                                                                    </td>
                                                                        <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                </tr>
                                                    </tbody>
                    </table>
                </div>
            </section>
                            <div class="aas-pagination"><span class="aps-shape aas-button"></span><div class="aas-cell-actions"><span class="aps-shape aas-page-button"></span><span class="aps-shape aas-page-button"></span><span class="aps-shape aas-page-button"></span><span class="aps-shape aas-page-button"></span></div></div>
                    </div>
    `,"list-users":`
        <section class="aas-list-refined aas-list--users">
            <div class="admin-page-heading aas-list-heading admin-create-heading">
                <div class="aas-list-heading-copy">
                    <span class="aps-shape aas-list-title"></span>
                                    </div>
                            </div>
                                        <div class="admin-panel aas-table-panel aas-list-panel ">
                                        <div class="table-responsive aas-table-scroll">
                        <table class="table table-hover align-middle mb-0 aas-table aas-list-table" role="presentation">
                            <thead><tr>
                                                                    <td class="aas-col-id"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-text"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-text"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-role"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-actions"><span class="aps-shape aas-label"></span></td>
                                                            </tr></thead>
                            <tbody>
                                                                    <tr>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-role">
                                                                                                    <span class="aps-shape aas-list-role "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-role">
                                                                                                    <span class="aps-shape aas-list-role aas-list-role-empty"></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-role">
                                                                                                    <span class="aps-shape aas-list-role aas-list-role-empty"></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-role">
                                                                                                    <span class="aps-shape aas-list-role aas-list-role-empty"></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-role">
                                                                                                    <span class="aps-shape aas-list-role aas-list-role-empty"></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-role">
                                                                                                    <span class="aps-shape aas-list-role aas-list-role-empty"></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-role">
                                                                                                    <span class="aps-shape aas-list-role aas-list-role-empty"></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-role">
                                                                                                    <span class="aps-shape aas-list-role aas-list-role-empty"></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-role">
                                                                                                    <span class="aps-shape aas-list-role aas-list-role-empty"></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                            </tbody>
                        </table>
                    </div>
                </div>
                                </section>
    `,"list-translations":`
        <section class="aas-list-refined aas-list--translations">
            <div class="admin-page-heading aas-list-heading admin-create-heading">
                <div class="aas-list-heading-copy">
                    <span class="aps-shape aas-list-title"></span>
                                    </div>
                                    <div class="aas-list-buttons admin-create-actions">
                        <span class="aps-shape aas-list-button"></span><span class="aps-shape aas-list-button"></span><span class="aps-shape aas-list-button"></span>                    </div>
                            </div>
                            <div class="d-flex flex-wrap align-items-end gap-3 aas-list-translation-filters">
                    <div class="admin-translation-group-filter aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>
                    <div class="admin-translation-search-filter aas-field"><span class="aps-shape aas-label"></span><div class="aas-list-search"><span class="aps-shape aas-input"></span><span class="aps-shape aas-list-search-button"></span></div></div>
                </div>
                                        <div class="admin-panel aas-table-panel aas-list-panel ">
                                        <div class="table-responsive aas-table-scroll">
                        <table class="table table-hover align-middle mb-0 aas-table aas-list-table" role="presentation">
                            <thead><tr>
                                                                    <td class="aas-col-check"><span class="aps-shape aas-list-check"></span></td>
                                                                    <td class="aas-col-key"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-copy"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-copy"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-actions"><span class="aps-shape aas-label"></span></td>
                                                            </tr></thead>
                            <tbody>
                                                                    <tr>
                                                                                    <td class="aas-col-check">
                                                                                                    <span class="aps-shape aas-list-check "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-copy">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-copy">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-check">
                                                                                                    <span class="aps-shape aas-list-check "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-copy">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span><span class="aps-shape aas-list-meta"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-copy">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span><span class="aps-shape aas-list-meta"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-check">
                                                                                                    <span class="aps-shape aas-list-check "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-copy">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-copy">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-check">
                                                                                                    <span class="aps-shape aas-list-check "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-copy">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-copy">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-check">
                                                                                                    <span class="aps-shape aas-list-check "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-copy">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span><span class="aps-shape aas-list-meta"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-copy">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span><span class="aps-shape aas-list-meta"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-check">
                                                                                                    <span class="aps-shape aas-list-check "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-copy">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-copy">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-check">
                                                                                                    <span class="aps-shape aas-list-check "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-copy">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-copy">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-check">
                                                                                                    <span class="aps-shape aas-list-check "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-copy">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span><span class="aps-shape aas-list-meta"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-copy">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span><span class="aps-shape aas-list-meta"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-check">
                                                                                                    <span class="aps-shape aas-list-check "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-copy">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-copy">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                            </tbody>
                        </table>
                    </div>
                </div>
                                        <div class="aas-pagination"><span class="aps-shape aas-list-button"></span><div class="aas-cell-actions"><span class="aps-shape aas-page-button"></span><span class="aps-shape aas-page-button"></span><span class="aps-shape aas-page-button"></span><span class="aps-shape aas-page-button"></span></div></div>
                    </section>
    `,"list-translation-groups":`
        <section class="aas-list-refined aas-list--translation-groups">
            <div class="admin-page-heading aas-list-heading admin-create-heading">
                <div class="aas-list-heading-copy">
                    <span class="aps-shape aas-list-title"></span>
                                    </div>
                                    <div class="aas-list-buttons admin-create-actions">
                        <span class="aps-shape aas-list-button"></span>                    </div>
                            </div>
                                        <div class="admin-panel aas-table-panel aas-list-panel ">
                                        <div class="table-responsive aas-table-scroll">
                        <table class="table table-hover align-middle mb-0 aas-table aas-list-table" role="presentation">
                            <thead><tr>
                                                                    <td class="aas-col-key"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-text"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-actions"><span class="aps-shape aas-label"></span></td>
                                                            </tr></thead>
                            <tbody>
                                                                    <tr>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                            </tbody>
                        </table>
                    </div>
                </div>
                                </section>
    `,"list-languages":`
        <section class="aas-list-refined aas-list--languages">
            <div class="admin-page-heading aas-list-heading admin-create-heading">
                <div class="aas-list-heading-copy">
                    <span class="aps-shape aas-list-title"></span>
                                    </div>
                                    <div class="aas-list-buttons admin-create-actions">
                        <span class="aps-shape aas-list-button"></span>                    </div>
                            </div>
                                        <div class="admin-panel aas-table-panel aas-list-panel ">
                                        <div class="table-responsive aas-table-scroll">
                        <table class="table table-hover align-middle mb-0 aas-table aas-list-table" role="presentation">
                            <thead><tr>
                                                                    <td class="aas-col-short-key"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-text"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-status"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-status"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-actions"><span class="aps-shape aas-label"></span></td>
                                                            </tr></thead>
                            <tbody>
                                                                    <tr>
                                                                                    <td class="aas-col-short-key">
                                                                                                    <span class="aps-shape aas-list-short-key "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-status">
                                                                                                    <span class="aps-shape aas-list-status "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-status">
                                                                                                    <span class="aps-shape aas-list-status "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-short-key">
                                                                                                    <span class="aps-shape aas-list-short-key "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-status">
                                                                                                    <span class="aps-shape aas-list-status "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-status">
                                                                                                    <span class="aps-shape aas-list-status "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                            </tbody>
                        </table>
                    </div>
                </div>
                                </section>
    `,"list-questions":`
        <section class="aas-list-refined aas-list--questions">
            <div class="admin-page-heading aas-list-heading admin-create-heading">
                <div class="aas-list-heading-copy">
                    <span class="aps-shape aas-list-title"></span>
                    <span class="aps-shape aas-subtitle"></span>                </div>
                                    <div class="aas-list-buttons admin-create-actions">
                        <span class="aps-shape aas-list-button"></span>                    </div>
                            </div>
                            <div class="admin-filter-card aas-list-question-filters">
                    <div class="row g-3 align-items-end">
                                                    <div class="col-lg-5 aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>
                                                    <div class="col-md-4 col-lg-2 aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>
                                                    <div class="col-md-4 col-lg-2 aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>
                                                <div class="col-md-4 col-lg-3 d-flex gap-2"><span class="aps-shape aas-list-filter-button"></span><span class="aps-shape aas-list-filter-button"></span></div>
                    </div>
                </div>
                                        <div class="admin-panel aas-table-panel aas-list-panel ">
                                        <div class="table-responsive aas-table-scroll">
                        <table class="table table-hover align-middle mb-0 aas-table aas-list-table" role="presentation">
                            <thead><tr>
                                                                    <td class="aas-col-id"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-question"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-type"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-text"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-id"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-actions"><span class="aps-shape aas-label"></span></td>
                                                            </tr></thead>
                            <tbody>
                                                                    <tr>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-question">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span><span class="aps-shape aas-list-meta"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-type">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span><span class="aps-shape aas-list-meta"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-question">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span><span class="aps-shape aas-list-meta"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-type">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span><span class="aps-shape aas-list-meta"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-question">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span><span class="aps-shape aas-cell"></span><span class="aps-shape aas-list-meta"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-type">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span><span class="aps-shape aas-list-meta"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-question">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span><span class="aps-shape aas-list-meta"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-type">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span><span class="aps-shape aas-list-meta"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-question">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span><span class="aps-shape aas-list-meta"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-type">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span><span class="aps-shape aas-list-meta"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-question">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span><span class="aps-shape aas-cell"></span><span class="aps-shape aas-list-meta"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-type">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span><span class="aps-shape aas-list-meta"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-question">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span><span class="aps-shape aas-list-meta"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-type">
                                                                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span><span class="aps-shape aas-list-meta"></span></div>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-id">
                                                                                                    <span class="aps-shape aas-list-id "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                            </tbody>
                        </table>
                    </div>
                </div>
                                        <div class="aas-pagination"><span class="aps-shape aas-list-button"></span><div class="aas-cell-actions"><span class="aps-shape aas-page-button"></span><span class="aps-shape aas-page-button"></span><span class="aps-shape aas-page-button"></span><span class="aps-shape aas-page-button"></span></div></div>
                    </section>
    `,"list-bonus-contexts":`
        <section class="aas-list-refined aas-list--bonus-contexts">
            <div class="admin-page-heading aas-list-heading admin-create-heading">
                <div class="aas-list-heading-copy">
                    <span class="aps-shape aas-list-title"></span>
                                    </div>
                                    <div class="aas-list-buttons admin-create-actions">
                        <span class="aps-shape aas-list-button"></span>                    </div>
                            </div>
                                        <div class="admin-panel aas-table-panel aas-list-panel ">
                                        <div class="table-responsive aas-table-scroll">
                        <table class="table table-hover align-middle mb-0 aas-table aas-list-table" role="presentation">
                            <thead><tr>
                                                                    <td class="aas-col-key"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-text"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-copy"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-status"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-actions"><span class="aps-shape aas-label"></span></td>
                                                            </tr></thead>
                            <tbody>
                                                                    <tr>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-copy">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-status">
                                                                                                    <span class="aps-shape aas-list-status "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-copy">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-status">
                                                                                                    <span class="aps-shape aas-list-status "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-copy">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-status">
                                                                                                    <span class="aps-shape aas-list-status "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                            </tbody>
                        </table>
                    </div>
                </div>
                                </section>
    `,"list-badge-categories":`
        <section class="aas-list-refined aas-list--badge-categories">
            <div class="admin-page-heading aas-list-heading admin-create-heading">
                <div class="aas-list-heading-copy">
                    <span class="aps-shape aas-list-title"></span>
                                    </div>
                                    <div class="aas-list-buttons admin-create-actions">
                        <span class="aps-shape aas-list-button"></span>                    </div>
                            </div>
                                        <div class="admin-panel aas-table-panel aas-list-panel ">
                                        <div class="table-responsive aas-table-scroll">
                        <table class="table table-hover align-middle mb-0 aas-table aas-list-table" role="presentation">
                            <thead><tr>
                                                                    <td class="aas-col-key"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-text"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-status"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-actions"><span class="aps-shape aas-label"></span></td>
                                                            </tr></thead>
                            <tbody>
                                                                    <tr>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-status">
                                                                                                    <span class="aps-shape aas-list-status "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-status">
                                                                                                    <span class="aps-shape aas-list-status "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-status">
                                                                                                    <span class="aps-shape aas-list-status "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-status">
                                                                                                    <span class="aps-shape aas-list-status "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-status">
                                                                                                    <span class="aps-shape aas-list-status "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-status">
                                                                                                    <span class="aps-shape aas-list-status "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-status">
                                                                                                    <span class="aps-shape aas-list-status "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                            </tbody>
                        </table>
                    </div>
                </div>
                                </section>
    `,"list-lookup-goals":`
        <section class="aas-list-refined aas-list--lookup-goals">
            <div class="admin-page-heading aas-list-heading admin-create-heading">
                <div class="aas-list-heading-copy">
                    <span class="aps-shape aas-list-title"></span>
                                    </div>
                            </div>
                            <div class="admin-tabs aas-list-tabs">
                    <span class="aps-shape aas-list-tab"></span><span class="aps-shape aas-list-tab"></span><span class="aps-shape aas-list-tab"></span>                </div>
                                        <div class="admin-panel aas-table-panel aas-list-panel admin-lookup-panel">
                                            <div class="admin-section-heading aas-list-block-heading"><span class="aps-shape aas-section-title"></span><span class="aps-shape aas-list-button"></span></div>
                                        <div class="table-responsive aas-table-scroll">
                        <table class="table table-hover align-middle mb-0 aas-table aas-list-table" role="presentation">
                            <thead><tr>
                                                                    <td class="aas-col-drag"><span class="aps-shape aas-list-check"></span></td>
                                                                    <td class="aas-col-key"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-text"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-dot"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-actions"><span class="aps-shape aas-label"></span></td>
                                                            </tr></thead>
                            <tbody>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                            </tbody>
                        </table>
                    </div>
                </div>
                            <div class="admin-panel aas-table-panel aas-list-panel admin-lookup-panel">
                                            <div class="admin-section-heading aas-list-block-heading"><span class="aps-shape aas-section-title"></span><span class="aps-shape aas-list-button"></span></div>
                                        <div class="table-responsive aas-table-scroll">
                        <table class="table table-hover align-middle mb-0 aas-table aas-list-table" role="presentation">
                            <thead><tr>
                                                                    <td class="aas-col-drag"><span class="aps-shape aas-list-check"></span></td>
                                                                    <td class="aas-col-key"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-text"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-dot"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-actions"><span class="aps-shape aas-label"></span></td>
                                                            </tr></thead>
                            <tbody>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                            </tbody>
                        </table>
                    </div>
                </div>
                            <div class="admin-panel aas-table-panel aas-list-panel admin-lookup-panel">
                                            <div class="admin-section-heading aas-list-block-heading"><span class="aps-shape aas-section-title"></span><span class="aps-shape aas-list-button"></span></div>
                                        <div class="table-responsive aas-table-scroll">
                        <table class="table table-hover align-middle mb-0 aas-table aas-list-table" role="presentation">
                            <thead><tr>
                                                                    <td class="aas-col-drag"><span class="aps-shape aas-list-check"></span></td>
                                                                    <td class="aas-col-key"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-text"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-dot"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-actions"><span class="aps-shape aas-label"></span></td>
                                                            </tr></thead>
                            <tbody>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                            </tbody>
                        </table>
                    </div>
                </div>
                                </section>
    `,"list-lookup-tasks":`
        <section class="aas-list-refined aas-list--lookup-tasks">
            <div class="admin-page-heading aas-list-heading admin-create-heading">
                <div class="aas-list-heading-copy">
                    <span class="aps-shape aas-list-title"></span>
                                    </div>
                            </div>
                            <div class="admin-tabs aas-list-tabs">
                    <span class="aps-shape aas-list-tab"></span><span class="aps-shape aas-list-tab"></span><span class="aps-shape aas-list-tab"></span>                </div>
                                        <div class="admin-panel aas-table-panel aas-list-panel admin-lookup-panel">
                                            <div class="admin-section-heading aas-list-block-heading"><span class="aps-shape aas-section-title"></span><span class="aps-shape aas-list-button"></span></div>
                                        <div class="table-responsive aas-table-scroll">
                        <table class="table table-hover align-middle mb-0 aas-table aas-list-table" role="presentation">
                            <thead><tr>
                                                                    <td class="aas-col-drag"><span class="aps-shape aas-list-check"></span></td>
                                                                    <td class="aas-col-key"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-text"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-dot"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-actions"><span class="aps-shape aas-label"></span></td>
                                                            </tr></thead>
                            <tbody>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                            </tbody>
                        </table>
                    </div>
                </div>
                            <div class="admin-panel aas-table-panel aas-list-panel admin-lookup-panel">
                                            <div class="admin-section-heading aas-list-block-heading"><span class="aps-shape aas-section-title"></span><span class="aps-shape aas-list-button"></span></div>
                                        <div class="table-responsive aas-table-scroll">
                        <table class="table table-hover align-middle mb-0 aas-table aas-list-table" role="presentation">
                            <thead><tr>
                                                                    <td class="aas-col-drag"><span class="aps-shape aas-list-check"></span></td>
                                                                    <td class="aas-col-key"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-text"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-dot"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-actions"><span class="aps-shape aas-label"></span></td>
                                                            </tr></thead>
                            <tbody>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                            </tbody>
                        </table>
                    </div>
                </div>
                            <div class="admin-panel aas-table-panel aas-list-panel admin-lookup-panel">
                                            <div class="admin-section-heading aas-list-block-heading"><span class="aps-shape aas-section-title"></span><span class="aps-shape aas-list-button"></span></div>
                                        <div class="table-responsive aas-table-scroll">
                        <table class="table table-hover align-middle mb-0 aas-table aas-list-table" role="presentation">
                            <thead><tr>
                                                                    <td class="aas-col-drag"><span class="aps-shape aas-list-check"></span></td>
                                                                    <td class="aas-col-key"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-text"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-dot"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-actions"><span class="aps-shape aas-label"></span></td>
                                                            </tr></thead>
                            <tbody>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                            </tbody>
                        </table>
                    </div>
                </div>
                                </section>
    `,"list-lookup-categories":`
        <section class="aas-list-refined aas-list--lookup-categories">
            <div class="admin-page-heading aas-list-heading admin-create-heading">
                <div class="aas-list-heading-copy">
                    <span class="aps-shape aas-list-title"></span>
                                    </div>
                            </div>
                            <div class="admin-tabs aas-list-tabs">
                    <span class="aps-shape aas-list-tab"></span><span class="aps-shape aas-list-tab"></span><span class="aps-shape aas-list-tab"></span>                </div>
                                        <div class="admin-panel aas-table-panel aas-list-panel admin-lookup-panel">
                                            <div class="admin-section-heading aas-list-block-heading"><span class="aps-shape aas-section-title"></span><span class="aps-shape aas-list-button"></span></div>
                                        <div class="table-responsive aas-table-scroll">
                        <table class="table table-hover align-middle mb-0 aas-table aas-list-table" role="presentation">
                            <thead><tr>
                                                                    <td class="aas-col-drag"><span class="aps-shape aas-list-check"></span></td>
                                                                    <td class="aas-col-key"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-text"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-dot"><span class="aps-shape aas-label"></span></td>
                                                                    <td class="aas-col-actions"><span class="aps-shape aas-label"></span></td>
                                                            </tr></thead>
                            <tbody>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                    <span class="aps-shape aas-list-dot"></span>                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                    <span class="aps-shape aas-list-dot"></span>                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                    <span class="aps-shape aas-list-dot"></span>                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                                    <tr>
                                                                                    <td class="aas-col-drag">
                                                                                                    <span class="aps-shape aas-list-drag "></span>
                                                                                                                                                </td>
                                                                                    <td class="aas-col-key">
                                                                                                    <span class="aps-shape aas-cell aas-list-key"></span>
                                                                                            </td>
                                                                                    <td class="aas-col-text">
                                                                                                    <span class="aps-shape aas-cell "></span>
                                                                                            </td>
                                                                                    <td class="aas-col-dot">
                                                                                                    <span class="aps-shape aas-list-dot "></span>
                                                    <span class="aps-shape aas-list-dot"></span>                                                                                            </td>
                                                                                    <td class="aas-col-actions">
                                                                                                    <div class="aas-cell-actions"><span class="aps-shape aas-list-row-button"></span><span class="aps-shape aas-list-row-button"></span></div>
                                                                                            </td>
                                                                            </tr>
                                                            </tbody>
                        </table>
                    </div>
                </div>
                                </section>
    `},xs=new Set(["users","translations","translation-groups","languages","preferences/questions","gamification/levels","gamification/xp-rules","gamification/bonuses","gamification/badges","gamification/bonus-contexts","gamification/badge-categories","gamification/mascot-items"]);function Ds(s,a){if(s.origin!==a.origin||s.hash)return null;const n=a.pathname.replace(/\/+$/,""),t=s.pathname.replace(/\/+$/,"");if(t===n)return"dashboard";if(!t.startsWith(`${n}/`))return null;const e=t.slice(n.length+1);if(e==="gamification")return"game-dashboard";if(e==="lookups"){const i=s.searchParams.get("section");return i==="categories"?"list-lookup-categories":i==="tasks"?"list-lookup-tasks":"list-lookup-goals"}if(e==="gamification/mascot-items/defaults")return"mascot-defaults";if(/^gamification\/mascot-items\/(?:create|[^/]+\/edit)$/.test(e))return"mascot-editor";if(e==="gamification/coin-rewards"||e==="gamification/coin-rewards/edit")return"game-coin-rewards";const l=/^gamification\/(levels|xp-rules|mascot-items|bonuses|badges)$/.exec(e);if(l)return`game-${l[1]}`;const p={users:"list-users",translations:"list-translations","translation-groups":"list-translation-groups",languages:"list-languages","preferences/questions":"list-questions","gamification/bonus-contexts":"list-bonus-contexts","gamification/badge-categories":"list-badge-categories"};if(Object.hasOwn(p,e))return p[e];if(xs.has(e))return"table";if(/^lookups\/[^/]+\/(?:create\/[^/]+|[^/]+\/[^/]+\/edit)$/.test(e))return"form";for(const i of xs){if(!e.startsWith(`${i}/`))continue;const c=e.slice(i.length+1);if(c==="create"||/^[^/]+\/edit$/.test(c)||i==="translations"&&/^[^/]+\/[^/]+\/edit$/.test(c))return"form"}return null}function En(s=document){const a=s.defaultView,n=s.querySelector("#admin-main"),t=n==null?void 0:n.querySelector("[data-admin-skeleton-host]"),e=t==null?void 0:t.parentElement;if(!t||!e||t.dataset.adminSkeletonReady)return;t.dataset.adminSkeletonReady="1";const l=new URL(t.dataset.adminBase,a.location.href),p=new Map(Object.entries(kn));let i,c,d,u,o,b=!1;function m(h=!1){a.clearTimeout(i),a.clearTimeout(c),b&&(b=!1,e.removeAttribute("data-admin-skeleton-loading"),d===null?n.removeAttribute("aria-busy"):n.setAttribute("aria-busy",d),t.hidden=!0,t.replaceChildren(),h&&u&&(o!=null&&o.isConnected&&s.activeElement===s.body&&o.focus({preventScroll:!0}),a.scrollTo(u.x,u.y)),u=null,o=null)}function v(h){if(m(!0),h.href===a.location.href)return;const E=p.get(Ds(h,l));E&&(i=a.setTimeout(()=>{d=n.getAttribute("aria-busy"),u={x:a.scrollX,y:a.scrollY},o=s.activeElement;const S=s.createElement("template");S.innerHTML=E,t.replaceChildren(S.content),t.hidden=!1,n.setAttribute("aria-busy","true"),e.setAttribute("data-admin-skeleton-loading",""),b=!0,a.scrollTo(0,0),c=a.setTimeout(()=>m(!0),12e3)},160))}a.addEventListener("click",h=>{var S,f;if(h.defaultPrevented||h.button!==0||h.ctrlKey||h.metaKey||h.shiftKey||h.altKey)return;const E=(f=(S=h.target).closest)==null?void 0:f.call(S,"a[href]");!E||E.hasAttribute("download")||E.target&&E.target!=="_self"||E.hasAttribute("data-bs-toggle")||v(new URL(E.href,a.location.href))}),a.addEventListener("submit",h=>{const E=h.target;if(h.defaultPrevented||E.tagName!=="FORM")return;const S=h.submitter,f=(S==null?void 0:S.getAttribute("formmethod"))||E.method,M=(S==null?void 0:S.getAttribute("formtarget"))||E.target;if(f.toLowerCase()!=="get"||M&&M!=="_self")return;const P=(S==null?void 0:S.getAttribute("formaction"))||E.action,W=new URL(P,a.location.href);if(!Ds(W,l))return;const O=new FormData(E,S||void 0);O.has("_method")||(W.search=new URLSearchParams(O).toString(),v(W))}),a.addEventListener("pagehide",()=>m(!0)),a.addEventListener("pageshow",()=>m()),a.addEventListener("keydown",h=>{h.key==="Escape"&&m(!0)})}typeof document<"u"&&En();
