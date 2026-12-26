import React from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { expect, it, vi } from 'vitest';
const context = vi.hoisted(()=>({widgets:[],canManageViewLayouts:true,handleRef:()=>{}}));
vi.mock('react', async(original)=>({...await original(),useState:()=>[true,()=>{}],useSyncExternalStore:(_subscribe,_getSnapshot,getServerSnapshot)=>getServerSnapshot()}));
vi.mock('@dnd-kit/core',()=>({DndContext:({children})=>children,closestCenter:()=>{},useSensor:()=>{},useSensors:()=>{},PointerSensor:()=>{},KeyboardSensor:()=>{}}));
vi.mock('@dnd-kit/modifiers',()=>({restrictToVerticalAxis:()=>{},restrictToParentElement:()=>{}}));
vi.mock('@dnd-kit/sortable',()=>({SortableContext:({children})=>children,verticalListSortingStrategy:()=>{},useSortable:()=>({attributes:{},listeners:{},setNodeRef:()=>{},setActivatorNodeRef:context.handleRef,transform:null})}));
vi.mock('@dnd-kit/utilities',()=>({CSS:{Translate:{toString:()=>''}}}));
vi.mock('@verbb/plugin-kit-react/components/Popover',()=>({Popover:({children})=>children}));
vi.mock('@verbb/plugin-kit-react/components/Button',()=>({Button:()=>null}));
vi.mock('@verbb/plugin-kit-react/components/Icon',()=>({Icon:()=>null}));
vi.mock('@components/WidthPicker',()=>({WidthPicker:()=>null}));
vi.mock('@utils',()=>({cn:(...args)=>args.join(' ')}));
vi.mock('@dashboard/hooks/useAppStore',()=>({default:(selector)=>selector({canManageViewLayouts:context.canManageViewLayouts})}));
vi.mock('@dashboard/hooks/useWidgetStore',()=>({default:(selector)=>selector({widgets:context.widgets})}));
import { WidgetLayoutSettings } from './WidgetLayoutSettings.jsx';
it('keeps layout controls available when an extension widget has no browser component',()=>{
 globalThis.React=React; globalThis.Craft={t:(_category,message)=>message};
 context.canManageViewLayouts=true;
 context.widgets=[{__id:'healthy',component:{meta:{name:'Counter'}},data:{metricLabel:'Visitors',periodLabel:'Last 7 Days',width:'1'}},{__id:'extension',component:null,data:{type:'modules\\site\\Heatmap',width:'1'}}];
 const html=renderToStaticMarkup(<WidgetLayoutSettings/>);
 expect(html).toContain('Counter').toContain('Widget type unavailable');
 expect(html.match(/aria-label="Remove Widget"/g)).toHaveLength(2);
});
it('hides layout controls from view-only users',()=>{
 globalThis.React=React; globalThis.Craft={t:(_category,message)=>message};
 context.canManageViewLayouts=false;
 context.widgets=[];
 expect(renderToStaticMarkup(<WidgetLayoutSettings/>)).toBe('');
});
// Without a registered handle, dnd-kit moves focus to the row's first button after a keyboard move.
it('registers the drag handle of each row',()=>{
 globalThis.React=React; globalThis.Craft={t:(_category,message)=>message};
 context.canManageViewLayouts=true;
 context.widgets=[{__id:'one',component:null,data:{width:'2'}},{__id:'two',component:null,data:{width:'1'}}];
 const handles=[];
 const walk=(node)=>{
  if(Array.isArray(node)) return node.forEach(walk);
  if(!node?.props) return;
  if(node.props['aria-label']==='Drag to reorder') handles.push(node.props.ref);
  walk(typeof node.type==='function'?node.type(node.props):node.props.children);
 };
 walk(<WidgetLayoutSettings/>);
 expect(handles).toEqual([context.handleRef,context.handleRef]);
});
