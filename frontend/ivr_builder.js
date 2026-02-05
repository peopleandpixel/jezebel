import Drawflow from 'drawflow';
import 'drawflow/dist/drawflow.min.css';

window.initIVRBuilder = function(containerId, initialData) {
    const container = document.getElementById(containerId);
    if (!container) return;

    const editor = new Drawflow(container);
    editor.start();

    if (initialData) {
        editor.import(initialData);
    } else {
        // Add a starting node
        editor.addNode('start', 0, 1, 50, 50, 'start', {}, '<div><b>Start</b></div>');
    }

    window.ivrEditor = editor;

    // Zoom controls
    window.zoomIn = () => editor.zoom_in();
    window.zoomOut = () => editor.zoom_out();
    window.zoomReset = () => editor.zoom_reset();
    window.clearCanvas = () => {
        if (confirm('Are you sure you want to clear the canvas?')) {
            editor.clearModuleSelected();
            editor.addNode('start', 0, 1, 50, 50, 'start', {}, '<div><b>Start</b></div>');
        }
    };

    // Functions to add nodes
    window.addPlaybackNode = () => {
        const id = editor.addNode('playback', 1, 1, 100, 100, 'playback', { file: '' }, 
            `<div>
                <div class="font-bold border-b pb-1 mb-2">Playback</div>
                <input type="text" df-file placeholder="File name" class="input input-bordered input-xs w-full">
            </div>`
        );
        return id;
    };

    window.addMenuNode = () => {
        const id = editor.addNode('menu', 1, 11, 100, 100, 'menu', { timeout: 5 }, 
            `<div>
                <div class="font-bold border-b pb-1 mb-2">Menu</div>
                <div class="flex items-center gap-1 mb-2">
                    <span class="text-xs">Timeout:</span>
                    <input type="number" df-timeout class="input input-bordered input-xs w-16">
                </div>
                <div class="text-[10px] text-base-content/70">Outputs 1-10: Digits 0-9</div>
                <div class="text-[10px] text-base-content/70">Output 11: Timeout</div>
            </div>`
        );
        return id;
    };

    window.addSayNode = () => {
        const id = editor.addNode('say', 1, 1, 100, 100, 'say', { text: '' }, 
            `<div>
                <div class="font-bold border-b pb-1 mb-2">Say (TTS)</div>
                <textarea df-text placeholder="Text to speak" class="textarea textarea-bordered textarea-xs w-full"></textarea>
            </div>`
        );
        return id;
    };

    window.addRecordNode = () => {
        const id = editor.addNode('record', 1, 1, 100, 100, 'record', { filename: '' }, 
            `<div>
                <div class="font-bold border-b pb-1 mb-2">Record</div>
                <input type="text" df-filename placeholder="File name" class="input input-bordered input-xs w-full">
            </div>`
        );
        return id;
    };

    window.addWaitNode = () => {
        const id = editor.addNode('wait', 1, 1, 100, 100, 'wait', { seconds: 1 }, 
            `<div>
                <div class="font-bold border-b pb-1 mb-2">Wait</div>
                <input type="number" df-seconds placeholder="Seconds" class="input input-bordered input-xs w-full">
            </div>`
        );
        return id;
    };

    window.addLogicNode = () => {
        const id = editor.addNode('logic', 1, 2, 100, 100, 'logic', { condition: '' }, 
            `<div>
                <div class="font-bold border-b pb-1 mb-2">Logic</div>
                <input type="text" df-condition placeholder="Condition (e.g. \${EXTEN} == 100)" class="input input-bordered input-xs w-full">
                <div class="text-[10px] flex justify-between mt-1 px-1">
                    <span>True</span>
                    <span>False</span>
                </div>
            </div>`
        );
        return id;
    };

    window.addTransferNode = () => {
        const id = editor.addNode('transfer', 1, 0, 100, 100, 'transfer', { destination: '' }, 
            `<div>
                <div class="font-bold border-b pb-1 mb-2">Transfer</div>
                <input type="text" df-destination placeholder="Extension" class="input input-bordered input-xs w-full">
            </div>`
        );
        return id;
    };
    
    window.addHangupNode = () => {
        const id = editor.addNode('hangup', 1, 0, 100, 100, 'hangup', {}, '<div><b>Hangup</b></div>');
        return id;
    };

    window.addDialNode = () => {
        const id = editor.addNode('dial', 1, 1, 100, 100, 'dial', { destination: '', timeout: 30 }, 
            `<div>
                <div class="font-bold border-b pb-1 mb-2">Dial</div>
                <input type="text" df-destination placeholder="Extension/Trunk" class="input input-bordered input-xs w-full mb-1">
                <input type="number" df-timeout placeholder="Timeout" class="input input-bordered input-xs w-full">
            </div>`
        );
        return id;
    };

    window.addVoicemailNode = () => {
        const id = editor.addNode('voicemail', 1, 0, 100, 100, 'voicemail', { mailbox: '' }, 
            `<div>
                <div class="font-bold border-b pb-1 mb-2">Voicemail</div>
                <input type="text" df-mailbox placeholder="Mailbox@Context" class="input input-bordered input-xs w-full">
            </div>`
        );
        return id;
    };

    window.addSetVarNode = () => {
        const id = editor.addNode('setvar', 1, 1, 100, 100, 'setvar', { name: '', value: '' }, 
            `<div>
                <div class="font-bold border-b pb-1 mb-2">Set Variable</div>
                <input type="text" df-name placeholder="VAR_NAME" class="input input-bordered input-xs w-full mb-1">
                <input type="text" df-value placeholder="Value" class="input input-bordered input-xs w-full">
            </div>`
        );
        return id;
    };

    // Functions to add nodes at specific coordinates
    const addPlaybackNodeAt = (x, y) => {
        return editor.addNode('playback', 1, 1, x, y, 'playback', { file: '' },
            `<div>
                <div class="font-bold border-b pb-1 mb-2">Playback</div>
                <input type="text" df-file placeholder="File name" class="input input-bordered input-xs w-full">
            </div>`
        );
    };

    const addMenuNodeAt = (x, y) => {
        return editor.addNode('menu', 1, 11, x, y, 'menu', { timeout: 5 },
            `<div>
                <div class="font-bold border-b pb-1 mb-2">Menu</div>
                <div class="flex items-center gap-1 mb-2">
                    <span class="text-xs">Timeout:</span>
                    <input type="number" df-timeout class="input input-bordered input-xs w-16">
                </div>
                <div class="text-[10px] text-base-content/70">Outputs 1-10: Digits 0-9</div>
                <div class="text-[10px] text-base-content/70">Output 11: Timeout</div>
            </div>`
        );
    };

    const addSayNodeAt = (x, y) => {
        return editor.addNode('say', 1, 1, x, y, 'say', { text: '' },
            `<div>
                <div class="font-bold border-b pb-1 mb-2">Say (TTS)</div>
                <textarea df-text placeholder="Text to speak" class="textarea textarea-bordered textarea-xs w-full"></textarea>
            </div>`
        );
    };

    const addRecordNodeAt = (x, y) => {
        return editor.addNode('record', 1, 1, x, y, 'record', { filename: '' },
            `<div>
                <div class="font-bold border-b pb-1 mb-2">Record</div>
                <input type="text" df-filename placeholder="File name" class="input input-bordered input-xs w-full">
            </div>`
        );
    };

    const addWaitNodeAt = (x, y) => {
        return editor.addNode('wait', 1, 1, x, y, 'wait', { seconds: 1 },
            `<div>
                <div class="font-bold border-b pb-1 mb-2">Wait</div>
                <input type="number" df-seconds placeholder="Seconds" class="input input-bordered input-xs w-full">
            </div>`
        );
    };

    const addLogicNodeAt = (x, y) => {
        return editor.addNode('logic', 1, 2, x, y, 'logic', { condition: '' },
            `<div>
                <div class="font-bold border-b pb-1 mb-2">Logic</div>
                <input type="text" df-condition placeholder="Condition (e.g. \${EXTEN} == 100)" class="input input-bordered input-xs w-full">
                <div class="text-[10px] flex justify-between mt-1 px-1">
                    <span>True</span>
                    <span>False</span>
                </div>
            </div>`
        );
    };

    const addTransferNodeAt = (x, y) => {
        return editor.addNode('transfer', 1, 0, x, y, 'transfer', { destination: '' },
            `<div>
                <div class="font-bold border-b pb-1 mb-2">Transfer</div>
                <input type="text" df-destination placeholder="Extension" class="input input-bordered input-xs w-full">
            </div>`
        );
    };

    const addHangupNodeAt = (x, y) => {
        return editor.addNode('hangup', 1, 0, x, y, 'hangup', {}, '<div><b>Hangup</b></div>');
    };

    const addDialNodeAt = (x, y) => {
        return editor.addNode('dial', 1, 1, x, y, 'dial', { destination: '', timeout: 30 },
            `<div>
                <div class="font-bold border-b pb-1 mb-2">Dial</div>
                <input type="text" df-destination placeholder="Extension/Trunk" class="input input-bordered input-xs w-full mb-1">
                <input type="number" df-timeout placeholder="Timeout" class="input input-bordered input-xs w-full">
            </div>`
        );
    };

    const addVoicemailNodeAt = (x, y) => {
        return editor.addNode('voicemail', 1, 0, x, y, 'voicemail', { mailbox: '' },
            `<div>
                <div class="font-bold border-b pb-1 mb-2">Voicemail</div>
                <input type="text" df-mailbox placeholder="Mailbox@Context" class="input input-bordered input-xs w-full">
            </div>`
        );
    };

    const addSetVarNodeAt = (x, y) => {
        return editor.addNode('setvar', 1, 1, x, y, 'setvar', { name: '', value: '' },
            `<div>
                <div class="font-bold border-b pb-1 mb-2">Set Variable</div>
                <input type="text" df-name placeholder="VAR_NAME" class="input input-bordered input-xs w-full mb-1">
                <input type="text" df-value placeholder="Value" class="input input-bordered input-xs w-full">
            </div>`
        );
    };

    window.addNodeToDrawFlow = (name, x, y) => {
        if (editor.editor_mode === 'fixed') {
            return false;
        }
        
        const rect = container.getBoundingClientRect();
        // Calculate relative coordinates within the container
        let posX = x - rect.left;
        let posY = y - rect.top;

        // Apply zoom and internal translation
        // Drawflow editor object has pos_x, pos_y and zoom
        // Use Math.round to avoid potential issues with fractional coordinates in some browsers
        posX = Math.round((posX) / (editor.zoom) - (editor.pos_x / editor.zoom));
        posY = Math.round((posY) / (editor.zoom) - (editor.pos_y / editor.zoom));
        
        console.log(`Adding node ${name} at ${posX}, ${posY} (raw: ${x}, ${y}, zoom: ${editor.zoom}, pos: ${editor.pos_x}, ${editor.pos_y})`);
        
        if (!name) return;

        switch (name) {
            case 'playback':
                addPlaybackNodeAt(posX, posY);
                break;
            case 'menu':
                addMenuNodeAt(posX, posY);
                break;
            case 'say':
                addSayNodeAt(posX, posY);
                break;
            case 'record':
                addRecordNodeAt(posX, posY);
                break;
            case 'wait':
                addWaitNodeAt(posX, posY);
                break;
            case 'logic':
                addLogicNodeAt(posX, posY);
                break;
            case 'transfer':
                addTransferNodeAt(posX, posY);
                break;
            case 'hangup':
                addHangupNodeAt(posX, posY);
                break;
            case 'dial':
                addDialNodeAt(posX, posY);
                break;
            case 'voicemail':
                addVoicemailNodeAt(posX, posY);
                break;
            case 'setvar':
                addSetVarNodeAt(posX, posY);
                break;
            default:
                console.warn(`Unknown node type: ${name}`);
        }
    };
};
