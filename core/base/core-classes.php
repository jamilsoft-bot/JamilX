<?php
interface JX_PrototypeI{
    public function createTable($fields);
    public function delete($id);
    public function read($id);
    // public function create();
    public function insert($fields,$values);
}
class JX_Prototype{
    private $name,$fields;
    public function __construct($_name){
        $this->name = $_name;
    }
 
    public function setfields($_fields){
        
    }
    
    public function createTable($fields){
        if(Create_db_table($fields,$this->name)){
            return true;
        }else{
            return false;
        }
    }
    public function insert($fields,$values){
        if(JXdb_insert($this->name,$fields,$values)){
            return true;
        }
    }
    public function delete($id){
        if(JXdb_deleteRow($id,$this->name)){
            return true;
        }
    }
    public function read($id){
        return JXdb_readRow($this->name,$id);
    }
    public function readall(){
        return JXdb_readtable($this->name);
    }
}
interface JX_service{
    public function main();
}
interface JX_serviceI{
    public function main();
}
class JX_Serivce{
    private $title;
    public function setTitle($text = ''){
        $this->title = $text;
    }
    public function getTitle(){
        return $this->title;
    }
    public function is_multi_Url(){
        return false;
    }
    public function commingsoon(){
        echo "<h1>Action Comming Soon!</h1>";
    }
}
interface JX_ActionI{
    public function getTitle();
    public function getAction();
    public function getText();
}
class JX_Action{
    protected $title, $text;
    public function setTitle($text = ''){
        $this->title = $text;
    }
    public function addAction(){}
    public function getApi(){}
    public function getText(){
        return $this->text;
    }
    public function setText($text = ''){
        $this->text = $text;
    }
    public function getTitle(){
        return $this->title;
    }
    public function commingsoon(){
        echo "<h1>Action Comming Soon!</h1>";
    }
}

/**
 * Contract for class-based JamilX tasks.
 * Tasks are executed by JX_TaskEngine and may be called by Services, Actions,
 * Prototypes, or other tasks through the engine.
 */
interface JX_TaskI
{
    public function execute($input = null, $context = []);
}

/**
 * Base class for class-based JamilX tasks.
 * Concrete tasks implement handle(); execute() is the engine entrypoint.
 */
abstract class JX_Task implements JX_TaskI
{
    protected $input = null;
    protected $context = [];

    final public function execute($input = null, $context = [])
    {
        if (!is_array($context)) {
            throw new InvalidArgumentException('Task context must be an array.');
        }

        $this->input = $input;
        $this->context = $context;

        return $this->handle();
    }

    abstract protected function handle();

    protected function getInput()
    {
        return $this->input;
    }
 
    protected function getContext()
    {
        return $this->context;
    }

    /**
     * Invoke another task through the shared Task Engine.
     * The current context is forwarded unless an explicit context is supplied.
     */
    protected function runTask($taskName, $input = null, $context = null)
    {
        global $TASK_ENGINE;

        if (!isset($TASK_ENGINE) || !is_object($TASK_ENGINE) ||
            !method_exists($TASK_ENGINE, 'run')) {
            throw new LogicException('The JamilX Task Engine is not available.');
        }

        $taskContext = $context === null ? $this->context : $context;
        return $TASK_ENGINE->run($taskName, $input, $taskContext);
    }
}
