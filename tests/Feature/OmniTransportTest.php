<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Services\GeminiClient;
use Illuminate\Support\Facades\Http;
class OmniTransportTest extends TestCase {
 protected function setUp():void { parent::setUp(); config(['services.omniroute.key'=>'test','services.omniroute.model'=>'zed-hosted/gemini-3.8-flash','services.omniroute.base_url'=>'https://omni.seikouverse.com/v1']); Http::preventStrayRequests(); }
 public function test_text_image_and_tools_use_openai_transport():void {
 Http::fake(['*'=>Http::response(['choices'=>[['finish_reason'=>'tool_calls','message'=>['content'=>null,'tool_calls'=>[['id'=>'call1','type'=>'function','function'=>['name'=>'lookup','arguments'=>'{"id":111}']]]]]]])]);
 $r=app(GeminiClient::class)->generate(['contents'=>[['role'=>'user','parts'=>[['text'=>'read'],['inlineData'=>['mimeType'=>'image/png','data'=>'YWJj']]]]],'tools'=>[['functionDeclarations'=>[['name'=>'lookup','parameters'=>['type'=>'OBJECT','properties'=>['id'=>['type'=>'INTEGER']]]]]]]]);
 $this->assertSame(111,$r['parts'][0]['functionCall']['args']['id']);
 Http::assertSent(fn($q)=>$q->url()==='https://omni.seikouverse.com/v1/chat/completions' && $q['messages'][0]['content'][1]['image_url']['url']==='data:image/png;base64,YWJj' && $q['tools'][0]['function']['parameters']['type']==='object');
 }
 public function test_tool_result_matches_prior_call():void {
 Http::fake(['*'=>Http::response(['choices'=>[['finish_reason'=>'stop','message'=>['content'=>'done']]]])]);
 $r=app(GeminiClient::class)->generate(['contents'=>[['role'=>'model','parts'=>[['functionCall'=>['name'=>'lookup','args'=>['id'=>111]]]]],['role'=>'user','parts'=>[['functionResponse'=>['name'=>'lookup','response'=>['ok'=>true]]]]]]]);
 $this->assertSame('done',$r['parts'][0]['text']);
 Http::assertSent(fn($q)=>$q['messages'][1]['role']==='tool' && $q['messages'][1]['tool_call_id']===$q['messages'][0]['tool_calls'][0]['id']);
 }
 public function test_truncated_response_is_rejected():void {
 Http::fake(['*'=>Http::response(['choices'=>[['finish_reason'=>'length','message'=>['content'=>'partial']]]])]);
 $this->expectException(\RuntimeException::class); app(GeminiClient::class)->generate(['contents'=>[]]);
 }
}
