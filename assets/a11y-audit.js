// Loaded only in explicitly enabled, non-production QA environments.
window.addEventListener('load',async()=>{
  try {
    const result=await window.axe.run(document,{runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21a','wcag21aa']}});
    document.documentElement.dataset.a11yResults=JSON.stringify(result.violations.map(v=>({id:v.id,impact:v.impact,help:v.help,nodes:v.nodes.map(n=>({target:n.target,summary:n.failureSummary}))})));
    document.documentElement.dataset.a11yComplete='true';
  }catch(error){document.documentElement.dataset.a11yError=error.message;}
});
